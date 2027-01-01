// Prijedlozi uz polje za unos (kao tražilica u FIS-u): umjesto <input list="..."> koji Android WebView
// (AgroLog aplikacija) uopće ne prikazuje, a mobilni preglednici svaki drukčije, polje ima
// data-prijedlozi="id-datalista". Popis se čita iz <datalist> pri svakom tipkanju (Livewire ga smije
// osvježiti), traži se bilo koji dio naziva bez obzira na velika slova i kvačice (č, ć, š...),
// a odabir postavi vrijednost i javi je Livewireu (input + blur) kao da je upisana rukom.

const NAJVISE = 60;

const normaliziraj = (s) => (s || '').toString().toLowerCase()
    .replace(/đ/g, 'd').normalize('NFD').replace(/[\u0300-\u036f]/g, '')
    .replace(/[^a-z0-9%.,+/-]+/g, ' ').trim();

let polje = null;      // input za koji je izbornik otvoren
let izbornik = null;   // <ul> u body-ju
let stavke = [];       // trenutno prikazani prijedlozi
let aktivna = -1;

function izbornikEl() {
    if (izbornik) return izbornik;
    izbornik = document.createElement('ul');
    izbornik.className = 'prijedlozi-izbornik';
    izbornik.setAttribute('role', 'listbox');
    izbornik.hidden = true;
    // pointerdown/mousedown + preventDefault: polje ne gubi fokus prije odabira (inače bi Livewire spremio pola naziva);
    // odabir tek na click, da pomicanje popisa prstom ništa ne odabere
    izbornik.addEventListener('pointerdown', (e) => e.preventDefault());
    izbornik.addEventListener('mousedown', (e) => e.preventDefault());
    izbornik.addEventListener('click', (e) => {
        if (e.target.closest('li[data-vise]') && polje) { polje.dataset.sve = '1'; prikazi(polje); return; }
        const li = e.target.closest('li[data-i]');
        if (li) odaberi(Number(li.dataset.i));
    });
    document.body.appendChild(izbornik);
    return izbornik;
}

function opcije(input, id = input.dataset.prijedlozi) {
    const lista = document.getElementById(id);
    if (!lista) return [];
    const vidjeno = new Set();
    const out = [];
    for (const o of lista.querySelectorAll('option')) {
        const v = (o.value || '').trim();
        if (!v || vidjeno.has(v.toUpperCase())) continue;
        vidjeno.add(v.toUpperCase());
        out.push({ vrijednost: v, opis: o.label && o.label !== v ? o.label : '', kljuc: normaliziraj(v) });
    }
    return out;
}

function filtriraj(input, sve = opcije(input)) {
    const upit = normaliziraj(input.value);
    const rijeci = upit ? upit.split(' ') : [];
    if (!rijeci.length) return sve.slice(0, NAJVISE);
    const pocinje = [];
    const sadrzi = [];
    for (const o of sve) {
        if (!rijeci.every((r) => o.kljuc.includes(r))) continue;
        (o.kljuc.startsWith(rijeci[0]) ? pocinje : sadrzi).push(o);
        if (pocinje.length >= NAJVISE) break;
    }
    return pocinje.concat(sadrzi).slice(0, NAJVISE);
}

function oznaci(tekst, upit) {
    const esc = (s) => s.replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    const r = normaliziraj(upit).split(' ')[0];
    if (!r) return esc(tekst);
    // isti indeksi u normaliziranom i izvornom tekstu vrijede dok normalizacija ne mijenja duljinu (kvačice, đ → d)
    const n = tekst.toLowerCase().replace(/đ/g, 'd').normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    const i = n.length === tekst.length ? n.indexOf(r) : -1;
    if (i < 0) return esc(tekst);
    return esc(tekst.slice(0, i)) + '<mark>' + esc(tekst.slice(i, i + r.length)) + '</mark>' + esc(tekst.slice(i + r.length));
}

function postavi() {
    if (!polje || !izbornik || izbornik.hidden) return;
    const r = polje.getBoundingClientRect();
    const vv = window.visualViewport;
    const visina = vv ? vv.height + vv.offsetTop : window.innerHeight;
    const ispod = visina - r.bottom;
    const iznad = r.top;
    const gore = ispod < 180 && iznad > ispod;
    izbornik.style.left = Math.max(4, r.left) + 'px';
    izbornik.style.width = Math.max(r.width, Math.min(320, window.innerWidth - 8)) + 'px';
    izbornik.style.maxHeight = Math.max(120, Math.min(288, (gore ? iznad : ispod) - 8)) + 'px';
    if (gore) {
        izbornik.style.top = '';
        izbornik.style.bottom = (window.innerHeight - r.top + 2) + 'px';
    } else {
        izbornik.style.bottom = '';
        izbornik.style.top = (r.bottom + 2) + 'px';
    }
    // ne izlazi preko desnog ruba
    const desno = izbornik.getBoundingClientRect().right;
    if (desno > window.innerWidth - 4) izbornik.style.left = Math.max(4, window.innerWidth - 4 - izbornik.offsetWidth) + 'px';
}

// Uži popis (data-prijedlozi-prvo="id-datalista", npr. sredstva registrirana za odabranu kulturu) ide prvi,
// a na dnu je "Prikaži sve" koji otvori cijeli popis. Kad u užem popisu nema traženog, odmah se vide ostali.
function odjeljci(input) {
    const lista = input.dataset.prijedloziPrvo ? document.getElementById(input.dataset.prijedloziPrvo) : null;
    const uze = lista ? opcije(input, lista.id) : [];
    if (!uze.length) return [{ stavke: filtriraj(input) }];
    const uzi = filtriraj(input, uze);
    const uUzem = new Set(uze.map((o) => o.vrijednost.toUpperCase()));
    const ostali = () => filtriraj(input, opcije(input).filter((o) => !uUzem.has(o.vrijednost.toUpperCase())));
    if (input.dataset.sve === '1') {
        return [{ naslov: lista.dataset.naslov, stavke: uzi }, { naslov: 'Ostalo', stavke: ostali() }];
    }
    if (!uzi.length) {
        return input.value.trim() ? [{ naslov: 'Nije na popisu „' + lista.dataset.naslov + '”', stavke: ostali() }] : [{ stavke: filtriraj(input) }];
    }
    return [{ naslov: lista.dataset.naslov, stavke: uzi, vise: lista.dataset.sve || 'Prikaži sve' }];
}

function prikazi(input) {
    polje = input;
    const dijelovi = odjeljci(input).filter((d) => d.stavke.length);
    stavke = dijelovi.flatMap((d) => d.stavke);
    const ul = izbornikEl();
    const tocno = stavke.length === 1 && stavke[0].vrijednost.toUpperCase() === input.value.trim().toUpperCase();
    if (!stavke.length || tocno) { zatvori(); return; }
    aktivna = -1;
    let i = 0;
    ul.innerHTML = dijelovi.map((d) =>
        (d.naslov ? `<li class="prijedlozi-naslov" aria-hidden="true">${oznaci(d.naslov, '')}</li>` : '')
        + d.stavke.map((s) => `<li data-i="${i++}" role="option"><span class="prijedlozi-naziv">${oznaci(s.vrijednost, input.value)}</span>`
            + (s.opis ? `<span class="prijedlozi-opis">${oznaci(s.opis, '')}</span>` : '') + '</li>').join('')
        + (d.vise ? `<li class="prijedlozi-vise" data-vise="1">${oznaci(d.vise, '')} ▾</li>` : '')).join('');
    ul.hidden = false;
    ul.scrollTop = 0;
    postavi();
}

function zatvori() {
    if (izbornik) izbornik.hidden = true;
    aktivna = -1;
}

function odaberi(i) {
    const s = stavke[i];
    const input = polje;
    if (!s || !input) return;
    input.value = s.vrijednost;
    zatvori();
    input.dispatchEvent(new Event('input', { bubbles: true }));
    input.dispatchEvent(new Event('change', { bubbles: true }));
    // stvarni blur: wire:model.live.blur tada pošalje vrijednost, a na mobitelu se skloni tipkovnica
    input.blur();
}

function pomakni(smjer) {
    if (!izbornik || izbornik.hidden || !stavke.length) return;
    aktivna = (aktivna + smjer + stavke.length) % stavke.length;
    izbornik.querySelectorAll('li[data-i]').forEach((li) => li.classList.toggle('aktivna', Number(li.dataset.i) === aktivna));
    izbornik.querySelector('li.aktivna')?.scrollIntoView({ block: 'nearest' });
}

export function pokreniPrijedloge() {
    const jePolje = (el) => el instanceof HTMLInputElement && el.dataset.prijedlozi;

    document.addEventListener('focusin', (e) => { if (jePolje(e.target)) prikazi(e.target); });
    document.addEventListener('input', (e) => { if (jePolje(e.target) && e.isTrusted) prikazi(e.target); });
    document.addEventListener('focusout', (e) => { if (e.target === polje) { delete polje.dataset.sve; zatvori(); } });
    document.addEventListener('keydown', (e) => {
        if (e.target !== polje || !izbornik || izbornik.hidden) return;
        if (e.key === 'ArrowDown') { e.preventDefault(); pomakni(1); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); pomakni(-1); }
        else if (e.key === 'Enter' && aktivna >= 0) { e.preventDefault(); odaberi(aktivna); }
        else if (e.key === 'Escape') { zatvori(); }
    });
    // pomicanje stranice ili tipkovnica na mobitelu: izbornik prati polje
    window.addEventListener('scroll', postavi, true);
    window.addEventListener('resize', postavi);
    window.visualViewport?.addEventListener('resize', postavi);
}
