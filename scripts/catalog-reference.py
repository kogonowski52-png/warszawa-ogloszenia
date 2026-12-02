"""Generate the Stage 06 reference SQL from the reviewed local sources."""
import csv
import json
import re
import sys
import unicodedata
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
REFERENCE = ROOT / 'portal/database/reference'
OUTPUT = ROOT / 'portal/database/sql/06-catalog-seed.sql'


def slug(text):
    folded = unicodedata.normalize('NFKD', text.lower().replace('ł', 'l'))
    return re.sub(r'[^a-z0-9]+', '-', folded.encode('ascii', 'ignore').decode()).strip('-')


def sql(value):
    if value is None:
        return 'NULL'
    if isinstance(value, int):
        return str(value)
    return "_utf8mb4 X'" + value.encode('utf-8').hex() + "'" if value else "''"


def json_sql(value):
    return sql(json.dumps(value, separators=(',', ':'), ensure_ascii=False))


def rows(filename):
    for line in (REFERENCE / filename).read_text().splitlines():
        if line and not line.startswith('#'):
            yield line.split('|')


def build():
    statements = [
        'INSERT IGNORE INTO catalog_settings (id,radii) VALUES (1,JSON_ARRAY(5,10,15,25,50,75,100))',
        """INSERT IGNORE INTO permissions (slug,name) VALUES
        ('catalog.categories','Zarządzanie drzewem kategorii'),
        ('catalog.attributes','Zarządzanie atrybutami i słownikami'),
        ('catalog.locations','Zarządzanie lokalizacjami'),
        ('search.reports','Raporty i konfiguracja wyszukiwarki')""",
        """INSERT IGNORE INTO permission_role (permission_id,role_id)
        SELECT p.id,r.id FROM permissions p CROSS JOIN roles r
        WHERE r.slug IN ('administrator','superadministrator')
          AND p.slug IN ('catalog.categories','catalog.attributes','catalog.locations','search.reports')""",
    ]
    categories = {}
    roots = {fields[0] for fields in rows('categories.tsv') if not fields[0].startswith('>')}
    root = ''
    icon = ''
    for fields in rows('categories.tsv'):
        if not fields[0].startswith('>'):
            root, name, icon = fields
            assert root not in categories
            categories[root] = (name, None, icon)
            continue
        name, leaves = fields
        name = name[1:]
        group = slug(name)
        if group in categories or group in roots:
            group = root + '-' + group
        categories[group] = (name, root, icon)
        for label in leaves.split(';'):
            key = slug(label)
            if key in categories or key in roots:
                key = group + '-' + key
            assert key not in categories, key
            categories[key] = (label, group, icon)

    for index, (key, (name, parent, icon)) in enumerate(categories.items(), 1):
        ref = sql(key)
        color_policy = 'restricted' if key in ('zwierzeta', 'adopcje', 'zdrowie-i-uroda', 'rehabilitacja-i-sprzet') else 'allowed'
        source = f' FROM categories AS parent WHERE parent.reference_key={sql(parent)}' if parent else ''
        parent_id = 'parent.id' if parent else 'NULL'
        if parent is None:
            statements.append(f"""UPDATE categories SET reference_key={ref}, sort_order={index * 10}, icon={sql(icon)}, ad_policy={sql(color_policy)}
                WHERE slug={ref} AND reference_key IS NULL AND parent_id IS NULL""")
        statements.append(f"""INSERT IGNORE INTO categories (reference_key,slug,name,parent_id,sort_order,icon,ad_policy)
            SELECT {ref},{ref},{sql(name)},{parent_id},{index * 10},{sql(icon)},{sql(color_policy)}{source}""")
        statements.append(vocabulary('category', 'categories', key, name))

    dictionary_ids = set()
    for key, name, parent, options in rows('dictionaries.tsv'):
        assert not parent or parent in dictionary_ids, parent
        dictionary_ids.add(key)
        statements.append(f"""INSERT IGNORE INTO catalog_dictionaries (dictionary_key,name,source,parent_dictionary)
            VALUES ({sql(key)},{sql(name)},'Redakcja Warszawa Usługi',{sql(parent or None)})""")
        for index, entry in enumerate(options.split(';'), 1):
            entry_id, label = entry.split(':', 1)
            owner, entry_id = entry_id.split('/') if '/' in entry_id else (None, entry_id)
            statements.append(f"""INSERT IGNORE INTO catalog_dictionary_entries
                (dictionary_key,entry_key,parent_entry,label,search_label,sort_order)
                VALUES ({sql(key)},{sql(entry_id)},{sql(owner)},{sql(label)},{sql(slug(label).replace('-', ' '))},{index * 10})""")

    definitions = {}
    for category, key, label, kind, unit, limits, flags in rows('attributes.tsv'):
        assert category in categories, category
        props, _, options_raw = flags.partition('opts:')
        props = props.split(',')
        options = dict(option.split('=', 1) for option in options_raw.split(';')) if options_raw else {}
        aliases = dict(item.split(':', 1) for item in props if ':' in item)
        rules = {}
        dictionary = limits if limits in dictionary_ids else None
        if limits and not dictionary:
            numbers = list(map(int, limits.split(',')))
            rules = dict(zip(('min','max'), numbers, strict=True)) if len(numbers) == 2 else {'max': numbers[0]}
        definition = dict(id=aliases.get('field', key), type=kind, unit=unit or None, options=options, required='required' in props,
                          rules=rules, default=None, visible=True, card='card' in props, filterable=True, depends_on=aliases.get('depends'))
        contents = (definition, dictionary)
        if key not in definitions:
            definitions[key] = contents
            statements.append(f"""INSERT IGNORE INTO catalog_attributes (attribute_key,name,definition,dictionary_key)
                VALUES ({sql(key)},{sql(label)},{json_sql(definition)},{sql(dictionary)})""")
        else:
            assert definitions[key][0] == definition or definitions[key][0] == dict(definition,card=not definition['card']), key
        statements.append(f"""INSERT IGNORE INTO catalog_category_attributes (category_id,attribute_key,sort_order)
            SELECT id,{sql(key)},{500 + len(definitions)} FROM categories WHERE reference_key={sql(category)}""")

    locations = list(csv.DictReader((REFERENCE / 'locations.tsv').open(), delimiter='|'))
    for index, place in enumerate(locations, 1):
        key = place['slug']
        ref = sql(key)
        source_join = f" FROM locations AS parent WHERE parent.reference_key={sql(place['parent'])}" if place['parent'] else ''
        parent_id = 'parent.id' if place['parent'] else 'NULL'
        registry = sql(place['registry'] or None)
        latitude = place['latitude'] or 'NULL'
        longitude = place['longitude'] or 'NULL'
        origins = (['TERYT 2018-03'] if place['registry'] else []) + (['GeoNames:'+place['geonames']] if place['geonames'] else [])
        source = sql(' · '.join(origins))
        popular = int(place['popular'])
        aliases = list(filter(None, place['aliases'].split(';')))
        aliases_sql = json_sql(aliases)
        if key in ('warszawa','legionowo','piaseczno','pruszkow','zabki') or place['kind']=='district':
            statements.append(f"""UPDATE locations AS target LEFT JOIN locations AS parent ON parent.reference_key={sql(place['parent'])}
                SET target.reference_key={ref},target.parent_id=COALESCE(target.parent_id,parent.id),target.registry_id={registry},
                target.reference_latitude={latitude},target.reference_longitude={longitude},target.source={source},target.aliases={aliases_sql},target.popular={popular}
                WHERE target.slug={ref} AND target.reference_key IS NULL AND target.kind={sql(place['kind'])}""")
        statements.append(f"""INSERT IGNORE INTO locations
            (reference_key,slug,name,kind,parent_id,sort_order,popular,registry_id,reference_latitude,reference_longitude,source,aliases)
            SELECT {ref},{ref},{sql(place['name'])},{sql(place['kind'])},{parent_id},{index * 10},{popular},{registry},{latitude},{longitude},{source},{aliases_sql}{source_join}""")
        if place['kind'] not in ('region','county','municipality'):
            for term in [place['name'], *aliases]:
                statements.append(vocabulary('location','locations',key,term))

    for phrase, possibilities in rows('synonyms.tsv'):
        statements.append(f"""INSERT IGNORE INTO search_synonyms (phrase,equivalents) VALUES
            ({sql(phrase)},{json_sql(possibilities.split(';'))})""")
    for entity, phrase in enumerate(('Mieszkania na wynajem', 'Elektrycy w Warszawie', 'Samochody osobowe', 'Sprzątanie mieszkań'), 1):
        statements.append(f"""INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
            VALUES ('editorial',{entity},{sql(slug(phrase).replace('-', ' '))},{sql(phrase)})""")
    return ";\n\n".join(statements) + ";\n"


def vocabulary(surface, table, key, term):
    return f"""INSERT IGNORE INTO catalog_vocabulary (surface,entity_id,prefix,label)
        SELECT '{surface}',id,{sql(slug(term).replace('-', ' '))},{sql(term)} FROM {table}
        WHERE reference_key={sql(key)} AND slug={sql(key)}"""


result = build()
if sys.argv[1:] == ['--check']:
    if OUTPUT.read_text() != result:
        sys.exit('Run python3 scripts/catalog-reference.py after reference changes.')
else:
    OUTPUT.write_text(result)
