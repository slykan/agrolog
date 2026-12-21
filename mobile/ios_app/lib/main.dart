import 'dart:convert';
import 'dart:io';
import 'dart:math';

import 'package:crypto/crypto.dart';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_inappwebview/flutter_inappwebview.dart';
import 'package:flutter_web_auth_2/flutter_web_auth_2.dart';
import 'package:http/http.dart' as http;
import 'package:path_provider/path_provider.dart';
import 'package:share_plus/share_plus.dart';
import 'package:sign_in_with_apple/sign_in_with_apple.dart';
import 'package:url_launcher/url_launcher.dart';

import 'firebase_opcije.dart';

const origin = 'https://agro-log.app';
const pocetna = '$origin/dashboard';
const verzija = '1.0.0';

const zelena = Color(0xFF033728);
const limeta = Color(0xFF86BC25);

bool firebaseSpreman = false;

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  try {
    await Firebase.initializeApp(options: firebaseOpcije);
    firebaseSpreman = true;
  } catch (_) {
    // bez push obavijesti aplikacija i dalje radi
  }
  runApp(const AgroLogApp());
}

class AgroLogApp extends StatelessWidget {
  const AgroLogApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'AgroLog',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        colorScheme: ColorScheme.fromSeed(seedColor: zelena, primary: zelena, secondary: limeta),
        useMaterial3: true,
        navigationBarTheme: NavigationBarThemeData(
          backgroundColor: Colors.white,
          indicatorColor: limeta.withValues(alpha: 0.35),
          labelTextStyle: WidgetStateProperty.all(const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: zelena)),
        ),
      ),
      home: const Ljuska(),
    );
  }
}

/// Je li adresa na agro-log.app (https, bez porta i korisničkih podataka).
bool jeInterna(Uri? u) =>
    u != null && u.scheme == 'https' && u.host == 'agro-log.app' && (!u.hasPort || u.port == 443) && u.userInfo.isEmpty;

/// Izvještaji i izvozi koje aplikacija preuzme sama i ponudi za dijeljenje ili spremanje u Datoteke.
bool jePreuzimanje(Uri u) {
  final p = u.path.toLowerCase();
  return p.endsWith('.csv') || p.endsWith('.xlsx') || p.endsWith('.pdf') || p.startsWith('/izvjestaji/pdf/') || p.endsWith('/pdf');
}

class Odrediste {
  final String naziv;
  final IconData ikona;
  final String put;
  const Odrediste(this.naziv, this.ikona, this.put);
}

const unosi = [
  Odrediste('Na parceli sam', Icons.my_location, '/dashboard?na-parceli=1'),
  Odrediste('Prskanje', Icons.water_drop_outlined, '/prskanje'),
  Odrediste('Gnojidba', Icons.grass, '/gnojidba'),
  Odrediste('Berba i žetva', Icons.agriculture_outlined, '/berba'),
  Odrediste('Ostali radovi', Icons.handyman_outlined, '/radovi'),
];

const vise = [
  Odrediste('Tržnica', Icons.storefront_outlined, '/trznica'),
  Odrediste('Izvještaji', Icons.description_outlined, '/izvjestaji'),
  Odrediste('Skladište', Icons.inventory_2_outlined, '/skladiste'),
  Odrediste('Mehanizacija', Icons.precision_manufacturing_outlined, '/mehanizacija'),
  Odrediste('Troškovi', Icons.euro, '/troskovi'),
  Odrediste('Eko sheme', Icons.eco_outlined, '/eko-sheme'),
  Odrediste('Profil i obavijesti', Icons.person_outline, '/profile'),
];

class Ljuska extends StatefulWidget {
  const Ljuska({super.key});

  @override
  State<Ljuska> createState() => _LjuskaState();
}

class _LjuskaState extends State<Ljuska> with WidgetsBindingObserver {
  InAppWebViewController? web;
  PullToRefreshController? osvjezi;
  bool ucitava = true;
  bool greska = false;
  bool prijavljen = false;
  String put = '/dashboard';
  String? pushPotpis;
  String? cekaUrl; // adresa iz obavijesti prije nego je WebView spreman

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    osvjezi = PullToRefreshController(
      settings: PullToRefreshSettings(color: zelena),
      onRefresh: () async => web?.reload(),
    );
    _pushSlusaj();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) _provjeriKorisnika();
  }

  // ---------- navigacija ----------

  void otvori(String adresa) {
    final u = Uri.tryParse(adresa.startsWith('/') ? '$origin$adresa' : adresa);
    final cilj = jeInterna(u) ? u.toString() : pocetna;
    if (web == null) {
      cekaUrl = cilj;
      return;
    }
    web!.loadUrl(urlRequest: URLRequest(url: WebUri(cilj)));
  }

  int get odabraniTab {
    if (put.startsWith('/parcele')) return 1;
    if (unosi.any((o) => put.startsWith(o.put.split('?').first)) && !put.startsWith('/dashboard')) return 2;
    if (put.startsWith('/kalendar')) return 3;
    if (vise.any((o) => put.startsWith(o.put))) return 4;
    return 0;
  }

  void tab(int i) {
    switch (i) {
      case 0:
        otvori('/dashboard');
      case 1:
        otvori('/parcele');
      case 2:
        _izbornik('Novi unos', unosi);
      case 3:
        otvori('/kalendar');
      case 4:
        _izbornik('Više', vise);
    }
  }

  void _izbornik(String naslov, List<Odrediste> stavke) {
    HapticFeedback.selectionClick();
    showModalBottomSheet<void>(
      context: context,
      showDragHandle: true,
      backgroundColor: Colors.white,
      builder: (ctx) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 0, 20, 8),
              child: Text(naslov, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold, color: zelena)),
            ),
            for (final o in stavke)
              ListTile(
                leading: CircleAvatar(backgroundColor: limeta.withValues(alpha: 0.25), child: Icon(o.ikona, color: zelena)),
                title: Text(o.naziv, style: const TextStyle(fontWeight: FontWeight.w600)),
                onTap: () {
                  Navigator.pop(ctx);
                  otvori(o.put);
                },
              ),
            const SizedBox(height: 8),
          ],
        ),
      ),
    );
  }

  Future<NavigationActionPolicy> _presretni(InAppWebViewController c, NavigationAction a) async {
    final u = a.request.url;
    if (u == null) return NavigationActionPolicy.CANCEL;
    final glavni = a.isForMainFrame;
    if (u.scheme == 'about' || u.scheme == 'data' || u.scheme == 'blob') return NavigationActionPolicy.ALLOW;
    if (!glavni) return jeInterna(u) ? NavigationActionPolicy.ALLOW : NavigationActionPolicy.CANCEL;

    if (jeInterna(u)) {
      if (u.path == '/__aplikacija/ispis') {
        await c.printCurrentPage();
        return NavigationActionPolicy.CANCEL;
      }
      if (u.path == '/auth/google') {
        final q = <String, String>{};
        for (final k in ['savjetnik', 'prezentacija']) {
          final v = u.queryParameters[k];
          if (v != null) q[k] = v;
        }
        otvori(Uri.parse('$origin/auth/mobile/google').replace(queryParameters: q.isEmpty ? null : q).toString());
        return NavigationActionPolicy.CANCEL;
      }
      if (u.path == '/auth/mobile/google/launch') {
        _googlePrijava(u.toString());
        return NavigationActionPolicy.CANCEL;
      }
      if (u.path == '/auth/apple') {
        _applePrijava();
        return NavigationActionPolicy.CANCEL;
      }
      if (jePreuzimanje(u)) {
        _preuzmi(u);
        return NavigationActionPolicy.CANCEL;
      }
      return NavigationActionPolicy.ALLOW;
    }

    await _vanjska(u);
    return NavigationActionPolicy.CANCEL;
  }

  /// Vanjske poveznice: preglednik, mail, telefon, SMS, Viber, WhatsApp, karte. Ništa drugo.
  Future<void> _vanjska(Uri u) async {
    var cilj = u;
    if (u.scheme == 'geo') {
      final q = u.path.isNotEmpty ? u.path : (u.queryParameters['q'] ?? '');
      cilj = Uri.https('maps.apple.com', '/', {'q': q});
    }
    if (!['https', 'mailto', 'tel', 'sms', 'viber', 'whatsapp'].contains(cilj.scheme) && cilj.host != 'maps.apple.com') return;
    final ok = await launchUrl(cilj, mode: LaunchMode.externalApplication).catchError((_) => false);
    if (!ok) {
      _poruka(cilj.scheme == 'viber'
          ? 'Viber nije instaliran na ovom mobitelu.'
          : cilj.scheme == 'whatsapp'
              ? 'WhatsApp nije instaliran na ovom mobitelu.'
              : 'Nema aplikacije za otvaranje poveznice.');
    }
  }

  void _poruka(String tekst) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(tekst)));
  }

  // ---------- prijava ----------

  Future<void> _googlePrijava(String launch) async {
    try {
      final rezultat = await FlutterWebAuth2.authenticate(url: launch, callbackUrlScheme: 'agrolog');
      final u = Uri.parse(rezultat);
      final code = u.queryParameters['code'] ?? '';
      final state = u.queryParameters['state'] ?? '';
      final hex = RegExp(r'^[a-f0-9]{64}$');
      if (!hex.hasMatch(code) || !hex.hasMatch(state)) {
        if (u.queryParameters['error'] != 'cancelled') _poruka('Google prijava nije dovršena. Pokušajte ponovno.');
        return;
      }
      // vrijednosti u fragmentu, ne u adresi zahtjeva (ne ulaze u zapise servera)
      otvori('$origin/auth/mobile/google/return#code=$code&state=$state');
    } on PlatformException catch (e) {
      if (e.code != 'CANCELED') _poruka('Google prijava nije uspjela. Pokušajte ponovno.');
    }
  }

  Future<void> _applePrijava() async {
    final c = web;
    if (c == null) return;
    final sirovi = List.generate(32, (_) => Random.secure().nextInt(256)).map((b) => b.toRadixString(16).padLeft(2, '0')).join();
    try {
      final k = await SignInWithApple.getAppleIDCredential(
        scopes: [AppleIDAuthorizationScopes.email, AppleIDAuthorizationScopes.fullName],
        nonce: sha256.convert(utf8.encode(sirovi)).toString(),
      );
      final ime = [k.givenName, k.familyName].whereType<String>().join(' ').trim();
      final r = await c.callAsyncJavaScript(functionBody: '''
        const meta = document.querySelector('meta[name=csrf-token]');
        if (!meta) return { ok: false };
        const r = await fetch('/auth/apple/native', { method: 'POST', credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': meta.content },
          body: JSON.stringify({ identity_token: token, authorization_code: kod, ime: ime, nonce: nonce }) });
        try { return await r.json(); } catch (e) { return { ok: false }; }
      ''', arguments: {'token': k.identityToken, 'kod': k.authorizationCode, 'ime': ime, 'nonce': sirovi});
      final v = r?.value;
      if (v is Map && v['ok'] == true && v['url'] is String) {
        otvori(v['url'] as String);
      } else {
        _poruka((v is Map && v['poruka'] is String) ? v['poruka'] as String : 'Apple prijava nije uspjela. Pokušajte ponovno.');
        await c.reload();
      }
    } on SignInWithAppleAuthorizationException catch (e) {
      if (e.code != AuthorizationErrorCode.canceled) _poruka('Apple prijava nije uspjela. Pokušajte ponovno.');
    } catch (_) {
      _poruka('Apple prijava nije uspjela. Pokušajte ponovno.');
    }
  }

  // ---------- preuzimanja (PDF, Excel, CSV) ----------

  Future<void> _preuzmi(Uri u) async {
    _poruka('Preuzimam…');
    try {
      final kolacici = await CookieManager.instance().getCookies(url: WebUri(origin));
      final ua = await web?.evaluateJavascript(source: 'navigator.userAgent');
      final odgovor = await http.get(u, headers: {
        'Cookie': kolacici.map((k) => '${k.name}=${k.value}').join('; '),
        if (ua is String) 'User-Agent': ua,
      });
      if (odgovor.statusCode != 200) throw Exception(odgovor.statusCode);
      var ime = u.pathSegments.isNotEmpty ? u.pathSegments.last : 'agrolog';
      final cd = odgovor.headers['content-disposition'] ?? '';
      final m = RegExp(r'''filename\*?=(?:UTF-8'')?"?([^";]+)"?''', caseSensitive: false).firstMatch(cd);
      if (m != null) ime = Uri.decodeComponent(m.group(1)!);
      if (!ime.contains('.')) ime = '$ime.pdf';
      ime = ime.replaceAll(RegExp(r'[\\/:*?"<>|]'), '-');
      final dir = await getTemporaryDirectory();
      final datoteka = File('${dir.path}/$ime');
      await datoteka.writeAsBytes(odgovor.bodyBytes);
      if (!mounted) return;
      ScaffoldMessenger.of(context).hideCurrentSnackBar();
      final box = context.findRenderObject() as RenderBox?;
      await SharePlus.instance.share(ShareParams(
        files: [XFile(datoteka.path, mimeType: odgovor.headers['content-type'])],
        sharePositionOrigin: box == null ? null : box.localToGlobal(Offset.zero) & box.size,
      ));
    } catch (_) {
      _poruka('Preuzimanje nije uspjelo. Provjerite internet i pokušajte ponovno.');
    }
  }

  // ---------- korisnik i push ----------

  Future<void> _provjeriKorisnika() async {
    final c = web;
    if (c == null) return;
    final r = await c.evaluateJavascript(source: '''(() => { const m = document.querySelector('meta[name=agro-native-push]');
      return m ? [m.dataset.user || '', m.dataset.enabled || '0'] : null })()''');
    if (r == null) return; // stranica bez oznake (npr. greška): ne mijenjaj stanje
    final korisnik = (r is List && r.isNotEmpty) ? '${r[0]}' : '';
    final pushDa = r is List && r.length > 1 && '${r[1]}' == '1';
    final sad = RegExp(r'^\d+$').hasMatch(korisnik);
    if (sad != prijavljen && mounted) setState(() => prijavljen = sad);
    if (!sad) {
      pushPotpis = null;
      return;
    }
    if (pushDa) await _registrirajPush(korisnik);
  }

  Future<void> _registrirajPush(String korisnik) async {
    if (!firebaseSpreman) return;
    try {
      final fm = FirebaseMessaging.instance;
      final dozvola = await fm.requestPermission(alert: true, badge: true, sound: true);
      if (dozvola.authorizationStatus != AuthorizationStatus.authorized &&
          dozvola.authorizationStatus != AuthorizationStatus.provisional) {
        return;
      }
      String? apns = await fm.getAPNSToken();
      for (var i = 0; apns == null && i < 5; i++) {
        await Future<void>.delayed(const Duration(seconds: 1));
        apns = await fm.getAPNSToken();
      }
      if (apns == null) return;
      final token = await fm.getToken();
      if (token == null) return;
      final potpis = '$korisnik:$token';
      if (potpis == pushPotpis) return;
      final r = await web?.callAsyncJavaScript(functionBody: '''
        const meta = document.querySelector('meta[name=csrf-token]');
        if (!meta || location.origin !== 'https://agro-log.app') return false;
        const r = await fetch('/push/mobile/device', { method: 'POST', credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': meta.content },
          body: JSON.stringify({ token: token }) });
        return r.ok;
      ''', arguments: {'token': token});
      if (r?.value == true) pushPotpis = potpis;
    } catch (_) {
      // pokušat će ponovno na sljedećoj stranici
    }
  }

  void _pushSlusaj() {
    if (!firebaseSpreman) return;
    final fm = FirebaseMessaging.instance;
    fm.setForegroundNotificationPresentationOptions(alert: true, badge: true, sound: true);
    fm.getInitialMessage().then((m) {
      final url = m?.data['url'];
      if (url is String) otvori(url);
    });
    FirebaseMessaging.onMessageOpenedApp.listen((m) {
      final url = m.data['url'];
      if (url is String) otvori(url);
    });
    fm.onTokenRefresh.listen((_) {
      pushPotpis = null;
      _provjeriKorisnika();
    });
  }

  // ---------- izgled ----------

  @override
  Widget build(BuildContext context) {
    final traka = prijavljen && !put.startsWith('/login') && !put.startsWith('/register');
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (popped, _) async {
        if (!popped && await web?.canGoBack() == true) web?.goBack();
      },
      child: Scaffold(
        backgroundColor: Colors.white,
        body: SafeArea(
          bottom: !traka,
          child: Stack(
            children: [
              InAppWebView(
                initialUrlRequest: URLRequest(url: WebUri(pocetna)),
                pullToRefreshController: osvjezi,
                initialSettings: InAppWebViewSettings(
                  applicationNameForUserAgent: 'AgroLogNative/$verzija iOS',
                  javaScriptEnabled: true,
                  useShouldOverrideUrlLoading: true,
                  useOnDownloadStart: true,
                  allowsBackForwardNavigationGestures: true,
                  allowsInlineMediaPlayback: true,
                  javaScriptCanOpenWindowsAutomatically: false,
                  supportMultipleWindows: true,
                  isFraudulentWebsiteWarningEnabled: true,
                  disallowOverScroll: false,
                  sharedCookiesEnabled: true,
                ),
                onWebViewCreated: (c) {
                  web = c;
                  if (cekaUrl != null) {
                    final u = cekaUrl!;
                    cekaUrl = null;
                    otvori(u);
                  }
                },
                shouldOverrideUrlLoading: _presretni,
                onCreateWindow: (c, akcija) async {
                  // target="_blank": unutarnje u istom prikazu, vanjske izvan aplikacije
                  final u = akcija.request.url;
                  if (u != null) {
                    if (jeInterna(u)) {
                      jePreuzimanje(u) ? _preuzmi(u) : otvori(u.toString());
                    } else {
                      await _vanjska(u);
                    }
                  }
                  return false;
                },
                onDownloadStartRequest: (c, zahtjev) async {
                  if (jeInterna(zahtjev.url)) _preuzmi(zahtjev.url);
                },
                onLoadStart: (c, u) {
                  setState(() {
                    ucitava = true;
                    greska = false;
                    if (jeInterna(u)) put = u!.path;
                  });
                },
                onLoadStop: (c, u) async {
                  osvjezi?.endRefreshing();
                  setState(() {
                    ucitava = false;
                    if (jeInterna(u)) put = u!.path;
                  });
                  await _provjeriKorisnika();
                },
                onUpdateVisitedHistory: (c, u, _) {
                  if (jeInterna(u) && u!.path != put) setState(() => put = u.path);
                },
                onReceivedError: (c, zahtjev, e) {
                  if (zahtjev.isForMainFrame != false && e.type != WebResourceErrorType.CANCELLED) {
                    osvjezi?.endRefreshing();
                    setState(() {
                      greska = true;
                      ucitava = false;
                    });
                  }
                },
                onReceivedHttpError: (c, zahtjev, odgovor) {
                  if (zahtjev.isForMainFrame != false && (odgovor.statusCode ?? 0) >= 500) {
                    setState(() => greska = true);
                  }
                },
              ),
              if (ucitava) const LinearProgressIndicator(minHeight: 3, color: limeta, backgroundColor: Colors.transparent),
              if (greska) _greska(),
            ],
          ),
        ),
        bottomNavigationBar: traka
            ? NavigationBar(
                selectedIndex: odabraniTab,
                onDestinationSelected: tab,
                height: 64,
                destinations: const [
                  NavigationDestination(icon: Icon(Icons.dashboard_outlined), selectedIcon: Icon(Icons.dashboard), label: 'Pregled'),
                  NavigationDestination(icon: Icon(Icons.map_outlined), selectedIcon: Icon(Icons.map), label: 'Parcele'),
                  NavigationDestination(icon: Icon(Icons.add_circle_outline), selectedIcon: Icon(Icons.add_circle), label: 'Unos'),
                  NavigationDestination(icon: Icon(Icons.calendar_month_outlined), selectedIcon: Icon(Icons.calendar_month), label: 'Kalendar'),
                  NavigationDestination(icon: Icon(Icons.menu), label: 'Više'),
                ],
              )
            : null,
      ),
    );
  }

  Widget _greska() {
    return Positioned.fill(
      child: Container(
        color: Colors.white,
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            const Icon(Icons.wifi_off, size: 56, color: zelena),
            const SizedBox(height: 16),
            const Text('AgroLog trenutno nije dostupan.', style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold, color: zelena)),
            const SizedBox(height: 8),
            const Text('Provjerite internetsku vezu i pokušajte ponovno.', textAlign: TextAlign.center),
            const SizedBox(height: 24),
            FilledButton(
              onPressed: () {
                setState(() => greska = false);
                web?.reload();
              },
              child: const Text('Pokušaj ponovno'),
            ),
          ],
        ),
      ),
    );
  }
}
