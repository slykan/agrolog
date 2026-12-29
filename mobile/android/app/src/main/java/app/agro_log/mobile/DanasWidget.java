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
import org.json.JSONArray;
import org.json.JSONObject;

/**
 * Widget "AgroLog danas": radovi iz kalendara (kasne / danas / idućih dana) i karence u tijeku,
 * s gumbima Na parceli sam i + Prskanje. Mali widget (DanasWidgetMali) prikazuje samo brojke.
 * Podaci: GET /widget/danas s kolačićima aplikacije; zadnji odgovor se pamti za prikaz bez mreže.
 * Osvježava se svakih sat vremena, na ⟳ i kad aplikacija ode u pozadinu (nakon unosa).
 */
public class DanasWidget extends AppWidgetProvider {
    static final String OSVJEZI = "app.agro_log.mobile.DANAS_OSVJEZI";
    static final String PREFS = "danas_widget";
    static final int SVIJETLA = 0, TAMNA = 1, PROZIRNA = 2;

    @Override public void onUpdate(Context ctx, AppWidgetManager m, int[] ids) {
        prikaziSve(ctx, procitajSpremljeno(ctx));
        osvjezi(ctx);
    }

    @Override public void onReceive(Context ctx, Intent intent) {
        super.onReceive(ctx, intent);
        if (OSVJEZI.equals(intent.getAction())) osvjezi(ctx);
    }

    @Override public void onDeleted(Context ctx, int[] ids) {
        SharedPreferences.Editor e = ctx.getSharedPreferences(PREFS, Context.MODE_PRIVATE).edit();
        for (int id : ids) e.remove("pozadina_" + id);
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
        for (int id : m.getAppWidgetIds(new ComponentName(ctx, DanasWidget.class))) m.updateAppWidget(id, veliki(ctx, id, d));
        for (int id : m.getAppWidgetIds(new ComponentName(ctx, DanasWidgetMali.class))) m.updateAppWidget(id, mali(ctx, id, d));
    }

    // ---------- veliki widget ----------

    private static final int[][] RADOVI = {
        {R.id.rad1, R.id.rad1_crta, R.id.rad1_naslov, R.id.rad1_opis, R.id.rad1_oznaka},
        {R.id.rad2, R.id.rad2_crta, R.id.rad2_naslov, R.id.rad2_opis, R.id.rad2_oznaka},
        {R.id.rad3, R.id.rad3_crta, R.id.rad3_naslov, R.id.rad3_opis, R.id.rad3_oznaka},
    };
    private static final int[][] KARENCE = {
        {R.id.kar1, R.id.kar1_crta, R.id.kar1_naslov, R.id.kar1_oznaka},
        {R.id.kar2, R.id.kar2_crta, R.id.kar2_naslov, R.id.kar2_oznaka},
    };

    private static RemoteViews veliki(Context ctx, int id, JSONObject d) {
        RemoteViews v = new RemoteViews(ctx.getPackageName(), R.layout.widget_danas);
        int poz = pozadina(ctx, id);
        boolean svijetla = poz == SVIJETLA;
        int tekst = svijetla ? Color.parseColor("#1F2A24") : Color.WHITE;
        int sivo = svijetla ? Color.parseColor("#6B7C72") : Color.parseColor("#CCDDD3");
        v.setInt(R.id.korijen, "setBackgroundResource", podloga(poz));
        v.setTextColor(R.id.naslov, svijetla ? Color.parseColor("#033728") : Color.WHITE);
        for (int t : new int[]{R.id.datum, R.id.osvjezi, R.id.postavke, R.id.radovi_naslov, R.id.karence_naslov, R.id.poruka, R.id.vise}) v.setTextColor(t, sivo);

        v.setOnClickPendingIntent(R.id.naslov, otvori(ctx, NavigationPolicy.HOME));
        v.setOnClickPendingIntent(R.id.osvjezi, osvjeziIntent(ctx));
        v.setOnClickPendingIntent(R.id.postavke, postavke(ctx, id));
        v.setOnClickPendingIntent(R.id.gumb_parcela, otvori(ctx, NavigationPolicy.ORIGIN + "/dashboard?na-parceli=1"));
        v.setOnClickPendingIntent(R.id.gumb_prskanje, otvori(ctx, NavigationPolicy.ORIGIN + "/prskanje?novi=1"));
        v.setInt(R.id.gumb_prskanje, "setBackgroundResource", svijetla ? R.drawable.widget_gumb_svijetli : R.drawable.widget_red_tamni);
        v.setTextColor(R.id.gumb_prskanje, svijetla ? Color.parseColor("#033728") : Color.WHITE);

        for (int[] r : RADOVI) v.setViewVisibility(r[0], View.GONE);
        for (int[] r : KARENCE) v.setViewVisibility(r[0], View.GONE);
        v.setViewVisibility(R.id.vise, View.GONE);

        if (d == null || !d.optBoolean("prijavljen", false)) {
            v.setViewVisibility(R.id.sadrzaj, View.GONE);
            v.setViewVisibility(R.id.poruka, View.VISIBLE);
            v.setTextViewText(R.id.poruka, d == null ? "Nema veze s internetom. Dodirnite ⟳ za ponovni pokušaj." : "Prijavite se u aplikaciji AgroLog pa dodirnite ⟳.");
            v.setOnClickPendingIntent(R.id.poruka, d == null ? osvjeziIntent(ctx) : otvori(ctx, NavigationPolicy.HOME));
            v.setTextViewText(R.id.datum, "");
            return v;
        }
        v.setViewVisibility(R.id.sadrzaj, View.VISIBLE);
        v.setViewVisibility(R.id.poruka, View.GONE);
        v.setTextViewText(R.id.datum, d.optString("datum"));

        JSONArray radovi = d.optJSONArray("radovi");
        int nr = radovi == null ? 0 : Math.min(radovi.length(), RADOVI.length);
        for (int i = 0; i < nr; i++) {
            JSONObject r = radovi.optJSONObject(i);
            int[] ids = RADOVI[i];
            v.setViewVisibility(ids[0], View.VISIBLE);
            v.setInt(ids[0], "setBackgroundResource", svijetla ? R.drawable.widget_red_svijetli : R.drawable.widget_red_tamni);
            v.setInt(ids[1], "setBackgroundResource", crta(r.optString("boja")));
            v.setTextViewText(ids[2], r.optString("naslov"));
            v.setTextColor(ids[2], tekst);
            String opis = r.optString("opis");
            v.setViewVisibility(ids[3], opis.isEmpty() ? View.GONE : View.VISIBLE);
            v.setTextViewText(ids[3], opis);
            v.setTextColor(ids[3], sivo);
            v.setTextViewText(ids[4], r.optString("oznaka"));
            v.setTextColor(ids[4], boja(r.optString("boja"), svijetla));
            v.setOnClickPendingIntent(ids[0], otvori(ctx, r.optString("url", NavigationPolicy.ORIGIN + "/kalendar")));
        }
        int ukupno = d.optInt("radova");
        if (nr == 0) {
            v.setViewVisibility(R.id.vise, View.VISIBLE);
            v.setTextViewText(R.id.vise, "Nema planiranih radova u idućih 7 dana · Kalendar");
            v.setOnClickPendingIntent(R.id.vise, otvori(ctx, NavigationPolicy.ORIGIN + "/kalendar"));
        } else if (ukupno > nr) {
            v.setViewVisibility(R.id.vise, View.VISIBLE);
            v.setTextViewText(R.id.vise, "+ još " + (ukupno - nr) + " u kalendaru");
            v.setOnClickPendingIntent(R.id.vise, otvori(ctx, NavigationPolicy.ORIGIN + "/kalendar"));
        }

        JSONArray karence = d.optJSONArray("karence");
        int nk = karence == null ? 0 : Math.min(karence.length(), KARENCE.length);
        v.setViewVisibility(R.id.karence_naslov, nk == 0 ? View.GONE : View.VISIBLE);
        for (int i = 0; i < nk; i++) {
            JSONObject k = karence.optJSONObject(i);
            int[] ids = KARENCE[i];
            v.setViewVisibility(ids[0], View.VISIBLE);
            v.setInt(ids[0], "setBackgroundResource", svijetla ? R.drawable.widget_red_svijetli : R.drawable.widget_red_tamni);
            v.setInt(ids[1], "setBackgroundResource", crta(k.optString("boja")));
            v.setTextViewText(ids[2], k.optString("naslov"));
            v.setTextColor(ids[2], tekst);
            v.setTextViewText(ids[3], k.optString("oznaka"));
            v.setTextColor(ids[3], boja(k.optString("boja"), svijetla));
            v.setOnClickPendingIntent(ids[0], otvori(ctx, NavigationPolicy.ORIGIN + "/prskanje"));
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

    static int pozadina(Context ctx, int id) {
        return ctx.getSharedPreferences(PREFS, Context.MODE_PRIVATE).getInt("pozadina_" + id, SVIJETLA);
    }

    private static int podloga(int poz) {
        return poz == TAMNA ? R.drawable.widget_pozadina_tamna : poz == PROZIRNA ? R.drawable.widget_pozadina_prozirna : R.drawable.widget_pozadina_svijetla;
    }

    private static int crta(String boja) {
        return "crveno".equals(boja) ? R.drawable.widget_crta_crvena : "zuto".equals(boja) ? R.drawable.widget_crta_zuta : R.drawable.widget_crta_zelena;
    }

    private static int boja(String boja, boolean svijetla) {
        if ("crveno".equals(boja)) return Color.parseColor(svijetla ? "#B91C1C" : "#FCA5A5");
        if ("zuto".equals(boja)) return Color.parseColor(svijetla ? "#B45309" : "#FCD34D");
        return Color.parseColor(svijetla ? "#15803D" : "#86EFAC");
    }

    private static PendingIntent otvori(Context ctx, String url) {
        Intent i = new Intent(ctx, MainActivity.class).setAction(Intent.ACTION_VIEW).setData(Uri.parse(url))
            .addFlags(Intent.FLAG_ACTIVITY_NEW_TASK);
        return PendingIntent.getActivity(ctx, url.hashCode(), i, PendingIntent.FLAG_UPDATE_CURRENT | PendingIntent.FLAG_IMMUTABLE);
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
