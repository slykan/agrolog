package app.agro_log.mobile;

import android.app.PendingIntent;
import android.appwidget.AppWidgetManager;
import android.appwidget.AppWidgetProvider;
import android.content.ComponentName;
import android.content.Context;
import android.content.Intent;
import android.content.SharedPreferences;
import android.graphics.Color;
import android.net.Uri;
import android.view.View;
import android.widget.RemoteViews;
import java.util.Calendar;
import org.json.JSONObject;

/**
 * Widget "AgroLog danas": svi radovi iz kalendara (kasne / danas / idućih dana) i karence u tijeku u popisu s klizačem,
 * ili mjesečni kalendar (DanasWidgetKalendar je isti widget kojem je kalendar zadani prikaz; prikaz se bira u ⚙),
 * s gumbima Na parceli sam i + Prskanje. Mali widget (DanasWidgetMali) prikazuje samo brojke.
 * Podaci: GET /widget/danas s kolačićima aplikacije; zadnji odgovor se pamti za prikaz bez mreže.
 * Osvježava se svakih sat vremena, na ⟳ i kad aplikacija ode u pozadinu (nakon unosa).
 */
public class DanasWidget extends AppWidgetProvider {
    static final String OSVJEZI = "app.agro_log.mobile.DANAS_OSVJEZI";
    static final String MJESEC = "app.agro_log.mobile.DANAS_MJESEC";
    static final String EXTRA_POMAK = "pomak";
    static final String PREFS = "danas_widget";
    static final int SVIJETLA = 0, TAMNA = 1, PROZIRNA = 2;

    @Override public void onUpdate(Context ctx, AppWidgetManager m, int[] ids) {
        prikaziSve(ctx, procitajSpremljeno(ctx));
        osvjezi(ctx);
    }

    @Override public void onReceive(Context ctx, Intent intent) {
        super.onReceive(ctx, intent);
        if (OSVJEZI.equals(intent.getAction())) osvjezi(ctx);
        if (MJESEC.equals(intent.getAction())) {
            int id = intent.getIntExtra(AppWidgetManager.EXTRA_APPWIDGET_ID, 0), pomak = intent.getIntExtra(EXTRA_POMAK, 0);
            SharedPreferences p = ctx.getSharedPreferences(PREFS, Context.MODE_PRIVATE);
            p.edit().putInt("mjesec_" + id, pomak == 0 ? 0 : p.getInt("mjesec_" + id, 0) + pomak).apply();
            prikaziSve(ctx, procitajSpremljeno(ctx));
        }
    }

    @Override public void onDeleted(Context ctx, int[] ids) {
        SharedPreferences.Editor e = ctx.getSharedPreferences(PREFS, Context.MODE_PRIVATE).edit();
        for (int id : ids) e.remove("pozadina_" + id).remove("prikaz_" + id).remove("mjesec_" + id).remove("kal_" + id);
        e.apply();
    }

    /** Dohvati nove podatke u pozadini i nacrtaj sve widgete (veliki i mali). */
    static void osvjezi(Context ctx) {
        Context app = ctx.getApplicationContext();
        if (sviIdovi(app).length == 0) return;
        new Thread(() -> {
            JSONObject d = DanasApi.podaci();
            if (d != null) app.getSharedPreferences(PREFS, Context.MODE_PRIVATE).edit().putString("zadnje", d.toString()).apply();
            prikaziSve(app, d != null ? d : procitajSpremljeno(app));
        }).start();
    }

    private static int[] sviIdovi(Context ctx) {
        AppWidgetManager m = AppWidgetManager.getInstance(ctx);
        int[] a = m.getAppWidgetIds(new ComponentName(ctx, DanasWidget.class));
        int[] b = m.getAppWidgetIds(new ComponentName(ctx, DanasWidgetMali.class));
        int[] k = veliki(ctx);
        int[] sve = new int[a.length + b.length + k.length];
        System.arraycopy(a, 0, sve, 0, a.length);
        System.arraycopy(b, 0, sve, a.length, b.length);
        System.arraycopy(k, 0, sve, a.length + b.length, k.length);
        return sve;
    }

    /** Veliki widgeti: "AgroLog danas" i "AgroLog kalendar". */
    static int[] veliki(Context ctx) {
        AppWidgetManager m = AppWidgetManager.getInstance(ctx);
        int[] a = m.getAppWidgetIds(new ComponentName(ctx, DanasWidget.class));
        int[] b = m.getAppWidgetIds(new ComponentName(ctx, DanasWidgetKalendar.class));
        int[] sve = new int[a.length + b.length];
        System.arraycopy(a, 0, sve, 0, a.length);
        System.arraycopy(b, 0, sve, a.length, b.length);
        return sve;
    }

    static JSONObject procitajSpremljeno(Context ctx) {
        String s = ctx.getSharedPreferences(PREFS, Context.MODE_PRIVATE).getString("zadnje", null);
        try { return s == null ? null : new JSONObject(s); } catch (Exception e) { return null; }
    }

    static void prikaziSve(Context ctx, JSONObject d) {
        AppWidgetManager m = AppWidgetManager.getInstance(ctx);
        int[] veliki = veliki(ctx);
        for (int id : veliki) m.updateAppWidget(id, veliki(ctx, id, d));
        if (veliki.length > 0) {
            m.notifyAppWidgetViewDataChanged(veliki, R.id.lista);
            m.notifyAppWidgetViewDataChanged(veliki, R.id.k_mreza);
        }
        for (int id : m.getAppWidgetIds(new ComponentName(ctx, DanasWidgetMali.class))) m.updateAppWidget(id, mali(ctx, id, d));
    }

    // ---------- veliki widget: popis (DanasWidgetServis) ili kalendar (DanasKalendarServis) ----------

    private static RemoteViews veliki(Context ctx, int id, JSONObject d) {
        boolean kal = kalendar(ctx, id);
        RemoteViews v = new RemoteViews(ctx.getPackageName(), kal ? R.layout.widget_danas_kalendar : R.layout.widget_danas);
        int poz = pozadina(ctx, id);
        boolean svijetla = poz == SVIJETLA;
        int sivo = sivo(svijetla);
        int glavna = svijetla ? Color.parseColor("#033728") : Color.WHITE;
        v.setInt(R.id.korijen, "setBackgroundResource", podloga(poz));
        v.setTextColor(R.id.naslov, glavna);
        for (int t : new int[]{R.id.datum, R.id.osvjezi, R.id.postavke, R.id.poruka}) v.setTextColor(t, sivo);

        v.setOnClickPendingIntent(R.id.naslov, otvori(ctx, kal ? NavigationPolicy.ORIGIN + "/kalendar" : NavigationPolicy.HOME));
        v.setOnClickPendingIntent(R.id.osvjezi, osvjeziIntent(ctx));
        v.setOnClickPendingIntent(R.id.postavke, postavke(ctx, id));
        v.setOnClickPendingIntent(R.id.gumb_parcela, otvori(ctx, NavigationPolicy.ORIGIN + "/dashboard?na-parceli=1"));
        v.setOnClickPendingIntent(R.id.gumb_prskanje, otvori(ctx, NavigationPolicy.ORIGIN + "/prskanje?novi=1"));
        v.setInt(R.id.gumb_prskanje, "setBackgroundResource", svijetla ? R.drawable.widget_gumb_svijetli : R.drawable.widget_red_tamni);
        v.setTextColor(R.id.gumb_prskanje, glavna);

        boolean prijavljen = d != null && d.optBoolean("prijavljen", false);
        v.setViewVisibility(R.id.sadrzaj, prijavljen ? View.VISIBLE : View.GONE);
        v.setViewVisibility(R.id.poruka, prijavljen ? View.GONE : View.VISIBLE);
        if (!prijavljen) {
            v.setTextViewText(R.id.poruka, d == null ? "Nema veze s internetom. Dodirnite ⟳ za ponovni pokušaj." : "Prijavite se u aplikaciji AgroLog pa dodirnite ⟳.");
            v.setOnClickPendingIntent(R.id.poruka, d == null ? osvjeziIntent(ctx) : otvori(ctx, NavigationPolicy.HOME));
            v.setTextViewText(R.id.datum, "");
            return v;
        }
        v.setTextViewText(R.id.datum, d.optString("datum"));

        if (kal) {
            Calendar m = DanasKalendarServis.mjesec(ctx, id);
            v.setTextViewText(R.id.k_mjesec, DanasKalendarServis.naslovMjeseca(m));
            for (int t : new int[]{R.id.k_nazad, R.id.k_mjesec, R.id.k_naprijed}) v.setTextColor(t, glavna);
            for (int t : new int[]{R.id.k_d1, R.id.k_d2, R.id.k_d3, R.id.k_d4, R.id.k_d5, R.id.k_d6, R.id.k_d7}) v.setTextColor(t, sivo);
            v.setOnClickPendingIntent(R.id.k_nazad, pomakMjeseca(ctx, id, -1));
            v.setOnClickPendingIntent(R.id.k_naprijed, pomakMjeseca(ctx, id, 1));
            v.setOnClickPendingIntent(R.id.k_mjesec, pomakMjeseca(ctx, id, 0));
            Intent servis = new Intent(ctx, DanasKalendarServis.class).putExtra(AppWidgetManager.EXTRA_APPWIDGET_ID, id)
                .setData(Uri.parse("agrolog-widget://kalendar/" + id));
            v.setRemoteAdapter(R.id.k_mreza, servis);
            Intent dan = new Intent(ctx, DanasWidgetDan.class).putExtra(AppWidgetManager.EXTRA_APPWIDGET_ID, id)
                .setData(Uri.parse("agrolog-widget://dan/" + id)).addFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TASK);
            v.setPendingIntentTemplate(R.id.k_mreza, PendingIntent.getActivity(ctx, 2000 + id, dan, PendingIntent.FLAG_UPDATE_CURRENT | PendingIntent.FLAG_MUTABLE));
        } else {
            // svi radovi i karence u popisu s klizačem; jedinstveni URI po widgetu da Android ne miješa adaptere
            Intent servis = new Intent(ctx, DanasWidgetServis.class).putExtra(AppWidgetManager.EXTRA_APPWIDGET_ID, id)
                .setData(Uri.parse("agrolog-widget://popis/" + id));
            v.setRemoteAdapter(R.id.lista, servis);
            v.setEmptyView(R.id.lista, R.id.vise);
            v.setTextColor(R.id.vise, sivo);
            v.setOnClickPendingIntent(R.id.vise, otvori(ctx, NavigationPolicy.ORIGIN + "/kalendar"));
            // dodir na red: fill-in intent nosi adresu (DanasWidgetServis)
            Intent red = new Intent(ctx, MainActivity.class).setAction(Intent.ACTION_VIEW).addFlags(Intent.FLAG_ACTIVITY_NEW_TASK);
            v.setPendingIntentTemplate(R.id.lista, PendingIntent.getActivity(ctx, 3000 + id, red, PendingIntent.FLAG_UPDATE_CURRENT | PendingIntent.FLAG_MUTABLE));
        }
        return v;
    }

    // ---------- mali widget (2×2) ----------

    private static RemoteViews mali(Context ctx, int id, JSONObject d) {
        RemoteViews v = new RemoteViews(ctx.getPackageName(), R.layout.widget_danas_mali);
        int poz = pozadina(ctx, id);
        boolean svijetla = poz == SVIJETLA;
        int glavna = svijetla ? Color.parseColor("#033728") : Color.WHITE;
        int sivo = svijetla ? Color.parseColor("#6B7C72") : Color.parseColor("#CCDDD3");
        v.setInt(R.id.korijen, "setBackgroundResource", podloga(poz));
        v.setOnClickPendingIntent(R.id.korijen, otvori(ctx, NavigationPolicy.HOME));
        for (int t : new int[]{R.id.radova, R.id.karenci}) v.setTextColor(t, glavna);
        for (int t : new int[]{R.id.radova_opis, R.id.karenci_opis}) v.setTextColor(t, sivo);

        if (d == null || !d.optBoolean("prijavljen", false)) {
            v.setTextViewText(R.id.radova, "–");
            v.setTextViewText(R.id.radova_opis, d == null ? "nema veze" : "prijavite se");
            v.setTextViewText(R.id.radova_dodatak, "");
            v.setTextViewText(R.id.karenci, "–");
            v.setTextViewText(R.id.karenci_opis, "karence");
            v.setTextViewText(R.id.karenci_dodatak, "");
            return v;
        }
        int danas = d.optInt("danas"), kasni = d.optInt("kasni"), karenci = d.optInt("karenci");
        v.setTextViewText(R.id.radova, String.valueOf(danas));
        v.setTextViewText(R.id.radova_opis, danas == 1 ? "posao danas" : (danas >= 2 && danas <= 4 ? "posla danas" : "poslova danas"));
        v.setTextViewText(R.id.radova_dodatak, kasni > 0 ? kasni + " kasni" : "");
        v.setTextColor(R.id.radova_dodatak, boja("crveno", svijetla));
        v.setTextViewText(R.id.karenci, String.valueOf(karenci));
        v.setTextViewText(R.id.karenci_opis, karenci == 1 ? "karenca" : (karenci >= 2 && karenci <= 4 ? "karence" : "karenci"));
        JSONObject prva = d.optJSONObject("prva_karenca");
        v.setTextViewText(R.id.karenci_dodatak, prva != null ? prva.optString("oznaka") : "");
        v.setTextColor(R.id.karenci_dodatak, boja(prva != null ? prva.optString("boja") : "zeleno", svijetla));
        return v;
    }

    // ---------- pomoćno ----------

    /** Kalendar ili popis: izbor iz ⚙, inače zadano po vrsti widgeta ("AgroLog kalendar" = kalendar). */
    static boolean kalendar(Context ctx, int id) {
        SharedPreferences p = ctx.getSharedPreferences(PREFS, Context.MODE_PRIVATE);
        if (p.contains("prikaz_" + id)) return p.getBoolean("prikaz_" + id, false);
        AppWidgetManager m = AppWidgetManager.getInstance(ctx);
        android.appwidget.AppWidgetProviderInfo info = m.getAppWidgetInfo(id);
        return info != null && info.provider != null && DanasWidgetKalendar.class.getName().equals(info.provider.getClassName());
    }

    static int sivo(boolean svijetla) { return svijetla ? Color.parseColor("#6B7C72") : Color.parseColor("#CCDDD3"); }

    static int pozadina(Context ctx, int id) {
        return ctx.getSharedPreferences(PREFS, Context.MODE_PRIVATE).getInt("pozadina_" + id, SVIJETLA);
    }

    private static int podloga(int poz) {
        return poz == TAMNA ? R.drawable.widget_pozadina_tamna : poz == PROZIRNA ? R.drawable.widget_pozadina_prozirna : R.drawable.widget_pozadina_svijetla;
    }

    static int crta(String boja) {
        return "crveno".equals(boja) ? R.drawable.widget_crta_crvena : "zuto".equals(boja) ? R.drawable.widget_crta_zuta : R.drawable.widget_crta_zelena;
    }

    /** Boja crte = boja vrste rada iz kalendara (polje "kategorija"), na tamnoj pozadini posvijetljena 35 %; bez polja (stari server) boja stanja. */
    static int kategorija(org.json.JSONObject r, boolean svijetla) {
        int b;
        try { b = Color.parseColor(r.optString("kategorija")); } catch (Exception e) { return boja(r.optString("boja"), svijetla); }
        return posvijetli(b, svijetla);
    }

    /** Boja vrste rada na tamnoj pozadini widgeta posvijetljena 35 % da se vidi; na svijetloj ista kao u aplikaciji. */
    static int posvijetli(int b, boolean svijetla) {
        if (svijetla) return b;
        int cr = Color.red(b), cg = Color.green(b), cb = Color.blue(b);
        return Color.rgb(cr + (255 - cr) * 35 / 100, cg + (255 - cg) * 35 / 100, cb + (255 - cb) * 35 / 100);
    }

    static int boja(String boja, boolean svijetla) {
        if ("crveno".equals(boja)) return Color.parseColor(svijetla ? "#B91C1C" : "#FCA5A5");
        if ("zuto".equals(boja)) return Color.parseColor(svijetla ? "#B45309" : "#FCD34D");
        return Color.parseColor(svijetla ? "#15803D" : "#86EFAC");
    }

    private static PendingIntent otvori(Context ctx, String url) {
        Intent i = new Intent(ctx, MainActivity.class).setAction(Intent.ACTION_VIEW).setData(Uri.parse(url))
            .addFlags(Intent.FLAG_ACTIVITY_NEW_TASK);
        return PendingIntent.getActivity(ctx, url.hashCode(), i, PendingIntent.FLAG_UPDATE_CURRENT | PendingIntent.FLAG_IMMUTABLE);
    }

    private static PendingIntent pomakMjeseca(Context ctx, int id, int pomak) {
        Intent i = new Intent(ctx, DanasWidget.class).setAction(MJESEC).putExtra(AppWidgetManager.EXTRA_APPWIDGET_ID, id).putExtra(EXTRA_POMAK, pomak)
            .setData(Uri.parse("agrolog-widget://mjesec/" + id + "/" + pomak));
        return PendingIntent.getBroadcast(ctx, 4000 + id * 3 + pomak + 1, i, PendingIntent.FLAG_UPDATE_CURRENT | PendingIntent.FLAG_IMMUTABLE);
    }

    private static PendingIntent osvjeziIntent(Context ctx) {
        Intent i = new Intent(ctx, DanasWidget.class).setAction(OSVJEZI);
        return PendingIntent.getBroadcast(ctx, 7, i, PendingIntent.FLAG_UPDATE_CURRENT | PendingIntent.FLAG_IMMUTABLE);
    }

    private static PendingIntent postavke(Context ctx, int id) {
        Intent i = new Intent(ctx, DanasWidgetPostavke.class).putExtra(AppWidgetManager.EXTRA_APPWIDGET_ID, id)
            .setData(Uri.parse("agrolog-widget://postavke/" + id)).addFlags(Intent.FLAG_ACTIVITY_NEW_TASK);
        return PendingIntent.getActivity(ctx, 1000 + id, i, PendingIntent.FLAG_UPDATE_CURRENT | PendingIntent.FLAG_IMMUTABLE);
    }
}
