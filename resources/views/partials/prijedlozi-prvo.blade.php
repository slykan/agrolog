{{-- Uži popis prijedloga za odabranu kulturu (App\Support\PrijedloziZaKulturu); polje ga dobiva kroz data-prijedlozi-prvo="{{ $id }}" --}}
<datalist id="{{ $id }}" data-naslov="{{ $naslov }}" data-sve="{{ $sve }}">
    @foreach($stavke as $naziv => $opis)
        <option value="{{ $naziv }}" label="{{ $opis }}">
    @endforeach
</datalist>
