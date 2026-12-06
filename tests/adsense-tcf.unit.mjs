import assert from 'node:assert/strict';
import test from 'node:test';
import { eligibleTcf } from '../portal/resources/js/tcf.js';

test('TCF accepts only a loaded provider with all required permissions and a consent string', () => {
    const permissions = { 1: true, 2: true, 3: true, 4: true, 7: true, 9: true, 10: true };
    const accepted = {
        eventStatus: 'useractioncomplete', cmpStatus: 'loaded', cmpId: 28, gdprApplies: true,
        vendor: { consents: { 755: true } }, purpose: { consents: permissions },
    };
    assert.equal(eligibleTcf(accepted, 28, true), true);
    for (const data of [
        undefined, { ...accepted, cmpStatus: 'error' }, { ...accepted, eventStatus: 'cmpuishown' },
        { ...accepted, gdprApplies: undefined }, { ...accepted, cmpId: 7 }, { ...accepted, vendor: {} },
        { ...accepted, purposeOneTreatment: true },
        { ...accepted, purpose: { consents: { ...permissions, 1: false } } },
        { ...accepted, purpose: { consents: { ...permissions, 4: false } } },
        { ...accepted, publisher: { restrictions: { 1: { 755: 0 } } } },
    ]) assert.equal(eligibleTcf(data, 28, true), false);
    assert.equal(eligibleTcf(accepted, 28, false), false);
});
