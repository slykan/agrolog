# AgroLog za iOS — TODO (dogovoreno 17.12.2026., odgođeno)

iOS ne može iz Android koda: novi projekt Swift + WKWebView, build na Codemagicu (kao LastWish).
AgroLog nema plaćanja, pa Appleovo pravilo o in-app kupnji (3.1.1) ne vrijedi.

## Obavezno za Apple
- [ ] Sign in with Apple (4.8) na webu i u aplikaciji, jer imamo Google prijavu
- [ ] Brisanje računa unutar aplikacije (5.1.1)
- [ ] Poveznica na privatnost + App Privacy upitnik (lokacija, e-mail, slike)
- [ ] U aplikaciji sakriti web dijelove (footer, AdSense, kolačići, "Instaliraj"), prema User-Agentu AgroLogNative

## Mobilne funkcije (protiv 4.2 "samo web")
- [ ] 1. Donja traka: Pregled, Parcele, Unos, Kalendar, Više
- [ ] 2. "Na parceli sam": GPS prepozna parcelu i otvori brzi unos
- [ ] 3. Fotografija na terenu (kamera + GPS + datum) uz parcelu ili zapis
- [ ] 4. Offline unos + sinkronizacija (2. verzija)
- [ ] 5. Push preko APNs (Firebase) s akcijama
- [ ] 6. Face ID, dijeljenje PDF-a
- [ ] 7. Widget (kasnije)

Za prvu predaju: 1, 2, 3, 5 + obavezno.

## Redoslijed
1. Web: Apple prijava, brisanje računa, skrivanje web dijelova, brzi unos, upload fotografija
2. iOS projekt + Codemagic
3. Android 0.6 s istim funkcijama
4. App Store Connect: screenshotovi, opis, demo račun s izmišljenim gospodarstvom (nikad pravi podaci farmera)

## Treba od vlasnika
- Novi App ID s uključenim Sign in with Apple i Push Notifications
- Services ID + ključ za Apple prijavu na webu (isti developer račun kao LastWish)
