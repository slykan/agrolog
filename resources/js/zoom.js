// Povećanje slika u sadržaju: svaka <img data-zoom> na klik se otvara preko cijelog zaslona.
// Prvi prikaz sliku smjesti u zaslon; dodir na sliku prebacuje na punu veličinu (pomicanje prstom/mišem),
// ponovni dodir vraća prikaz u zaslon. Zatvara se ×, tipkom Esc ili klikom na tamnu pozadinu.
export function pokreniZoom() {
    let sloj = null;

    function zatvori() {
        if (!sloj) return;
        sloj.remove();
        sloj = null;
        document.documentElement.style.overflow = '';
        document.removeEventListener('keydown', naTipku);
    }

    function naTipku(e) {
        if (e.key === 'Escape') zatvori();
    }

    function otvori(izvor) {
        zatvori();
        const opis = izvor.dataset.zoomOpis || izvor.closest('figure')?.querySelector('figcaption')?.textContent?.trim() || izvor.alt || '';

        sloj = document.createElement('div');
        sloj.setAttribute('role', 'dialog');
        sloj.setAttribute('aria-modal', 'true');
        sloj.setAttribute('aria-label', opis || 'Povećana slika');
        sloj.style.cssText = 'position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.96);display:flex;flex-direction:column;';

        const okvir = document.createElement('div');
        okvir.style.cssText = 'flex:1;overflow:auto;display:flex;align-items:center;justify-content:center;padding:16px;-webkit-overflow-scrolling:touch;overscroll-behavior:contain;';

        const slika = document.createElement('img');
        slika.src = izvor.currentSrc || izvor.src;
        slika.alt = izvor.alt || '';
        const uZaslon = 'max-width:100%;max-height:100%;width:auto;height:auto;margin:auto;border-radius:8px;cursor:zoom-in;';
        slika.style.cssText = uZaslon;
        let puna = false;

        slika.addEventListener('click', (e) => {
            e.stopPropagation();
            const sirina = slika.naturalWidth;
            // ako slika već stane u zaslon, nema što povećavati
            if (!puna && sirina <= okvir.clientWidth - 32 && slika.naturalHeight <= okvir.clientHeight - 32) return;
            const r = slika.getBoundingClientRect();
            const px = (e.clientX - r.left) / r.width;
            const py = (e.clientY - r.top) / r.height;
            puna = !puna;
            if (puna) {
                okvir.style.alignItems = 'flex-start';
                okvir.style.justifyContent = 'flex-start';
                slika.style.cssText = `max-width:none;max-height:none;width:${sirina}px;height:auto;margin:auto;border-radius:8px;cursor:zoom-out;`;
                // zadrži mjesto na koje je korisnik dodirnuo
                okvir.scrollLeft = px * slika.offsetWidth - okvir.clientWidth / 2;
                okvir.scrollTop = py * slika.offsetHeight - okvir.clientHeight / 2;
            } else {
                okvir.style.alignItems = 'center';
                okvir.style.justifyContent = 'center';
                slika.style.cssText = uZaslon;
            }
            savjet.textContent = puna ? 'Pomičite sliku prstom · dodir za smanjenje' : 'Dodirnite sliku za punu veličinu';
        });

        const zatvoriGumb = document.createElement('button');
        zatvoriGumb.type = 'button';
        zatvoriGumb.setAttribute('aria-label', 'Zatvori');
        zatvoriGumb.textContent = '×';
        zatvoriGumb.style.cssText = 'position:absolute;top:10px;right:12px;width:44px;height:44px;border-radius:9999px;border:0;background:rgba(255,255,255,.15);color:#fff;font-size:30px;line-height:44px;cursor:pointer;z-index:1;';
        zatvoriGumb.addEventListener('click', zatvori);

        const dno = document.createElement('div');
        dno.style.cssText = 'padding:10px 16px 16px;text-align:center;color:rgba(255,255,255,.85);font:14px/1.4 Figtree,system-ui,sans-serif;';
        if (opis) {
            const p = document.createElement('div');
            p.textContent = opis;
            dno.appendChild(p);
        }
        const savjet = document.createElement('div');
        savjet.style.cssText = 'margin-top:4px;font-size:12px;color:rgba(255,255,255,.55);';
        savjet.textContent = 'Dodirnite sliku za punu veličinu';
        dno.appendChild(savjet);

        okvir.addEventListener('click', (e) => {
            if (e.target === okvir) zatvori();
        });

        okvir.appendChild(slika);
        sloj.append(zatvoriGumb, okvir, dno);
        document.body.appendChild(sloj);
        document.documentElement.style.overflow = 'hidden';
        document.addEventListener('keydown', naTipku);
        zatvoriGumb.focus();
    }

    document.addEventListener('click', (e) => {
        const img = e.target.closest?.('img[data-zoom]');
        if (!img || sloj?.contains(img)) return;
        e.preventDefault();
        otvori(img);
    });

    document.addEventListener('keydown', (e) => {
        const img = e.target.matches?.('img[data-zoom]') ? e.target : null;
        if (img && (e.key === 'Enter' || e.key === ' ')) {
            e.preventDefault();
            otvori(img);
        }
    });
}
