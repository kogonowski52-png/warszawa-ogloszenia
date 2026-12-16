<form method="post" action="{{ route('admin.cms.comments.decide',$identifier) }}" class="cms-form">@csrf
    <label>Rozstrzygnięcie<select name="state"><option value="approved">Zatwierdź</option><option value="rejected">Odrzuć</option></select></label>
    <label>Uzasadnienie<input name="reason" maxlength="250" required></label>
    <label><span><input type="checkbox" name="block" value="1"> Zablokuj komentarze tego użytkownika na 7 dni</span></label>
    <x-ui.button type="submit">Zapisz decyzję</x-ui.button>
</form>
