package app.agro_log.mobile;

import android.appwidget.AppWidgetManager;
import android.content.Context;
import android.content.Intent;
import android.graphics.Color;
import android.view.View;
import android.widget.RemoteViews;
import android.widget.RemoteViewsService;
import java.util.ArrayList;
import java.util.Calendar;
import java.util.List;
import java.util.Locale;
import org.json.JSONArray;
import org.json.JSONObject;

/**
 * Mreža dana za widget u načinu kalendara: tjedni od ponedjeljka, dan s događajima ima do 3 točkice u boji događaja
 * (prskanje, gnojidba, berba, plan...), dan s poslom koji kasni crveni okvir, danas broj u krugu. Podaci: /widget/danas?mjesec=Y-m,
 * spremaju se u "kal_ID" da ih DanasWidgetDan prikaže bez čekanja. Dodir na dan otvara DanasWidgetDan.
 */
public final class DanasKalendarServis extends RemoteViewsService {
    static final String[] MJESECI = {"Siječanj", "Veljača", "Ožujak", "Travanj", "Svibanj", "Lipanj",
        "Srpanj", "Kolovoz", "Rujan", "Listopad", "Studeni", "Prosinac"};
    static final int[] TOCKE = {R.id.d_t1, R.id.d_t2, R.id.d_t3};

    @Override public RemoteViewsFactory onGetViewFactory(Intent intent) {
        return new Tvornica(getApplicationContext(), intent.getIntExtra(AppWidgetManager.EXTRA_APPWIDGET_ID, 0));
    }

    /** Prvi dan prikazanog mjeseca (pomak od trenutnog, ‹ › na widgetu). */
    static Calendar mjesec(Context c, int widget) {
        Calendar m = Calendar.getInstance();
        m.set(Calendar.DAY_OF_MONTH, 1);
        m.set(Calendar.HOUR_OF_DAY, 12); m.set(Calendar.MINUTE, 0); m.set(Calendar.SECOND, 0); m.set(Calendar.MILLISECOND, 0);
        m.add(Calendar.MONTH, c.getSharedPreferences(DanasWidget.PREFS, Context.MODE_PRIVATE).getInt("mjesec_" + widget, 0));
        return m;
    }

    static String naslovMjeseca(Calendar m) { return MJESECI[m.get(Calendar.MONTH)] + " " + m.get(Calendar.YEAR) + "."; }

    static String ymd(Calendar d) {
        return String.format(Locale.ROOT, "%04d-%02d-%02d", d.get(Calendar.YEAR), d.get(Calendar.MONTH) + 1, d.get(Calendar.DAY_OF_MONTH));
    }

    /** Spremljeni kalendar widgeta ({mjesec, dani}) ili null. */
    static JSONObject spremljeno(Context c, int widget) {
        String s = c.getSharedPreferences(DanasWidget.PREFS, Context.MODE_PRIVATE).getString("kal_" + widget, null);
        try { return s == null ? null : new JSONObject(s); } catch (Exception e) { return null; }
    }

    private static final class Tvornica implements RemoteViewsFactory {
        private final Context c;
        private final int widget;
        private final List<String> dani = new ArrayList<>();
        private final List<Boolean> uMjesecu = new ArrayList<>();
        private JSONObject poDanima = new JSONObject();

        Tvornica(Context c, int widget) { this.c = c; this.widget = widget; }

        @Override public void onCreate() {}
        @Override public void onDestroy() {}

        @Override public void onDataSetChanged() {
            Calendar m = mjesec(c, widget);
            String mj = ymd(m).substring(0, 7);
            JSONObject d = DanasApi.podaci(mj);
            JSONObject kal = d != null ? d.optJSONObject("kalendar") : null;
            if (kal != null) {
                c.getSharedPreferences(DanasWidget.PREFS, Context.MODE_PRIVATE).edit().putString("kal_" + widget, kal.toString()).apply();
            } else {
                kal = spremljeno(c, widget);   // bez mreže: zadnje spremljeno, ako je za isti mjesec
                if (kal != null && !mj.equals(kal.optString("mjesec"))) kal = null;
            }
            JSONObject pd = kal != null ? kal.optJSONObject("dani") : null;
            poDanima = pd != null ? pd : new JSONObject();

            // ćelije: od ponedjeljka prije 1. u mjesecu do nedjelje nakon zadnjeg dana (5 ili 6 tjedana)
            dani.clear();
            uMjesecu.clear();
            int mjesec = m.get(Calendar.MONTH);
            Calendar dan = (Calendar) m.clone();
            dan.add(Calendar.DAY_OF_MONTH, -((dan.get(Calendar.DAY_OF_WEEK) + 5) % 7));
            Calendar kraj = (Calendar) m.clone();
            kraj.set(Calendar.DAY_OF_MONTH, m.getActualMaximum(Calendar.DAY_OF_MONTH));
            kraj.add(Calendar.DAY_OF_MONTH, (8 - kraj.get(Calendar.DAY_OF_WEEK)) % 7);
            while (!dan.after(kraj)) {
                dani.add(ymd(dan));
                uMjesecu.add(dan.get(Calendar.MONTH) == mjesec);
                dan.add(Calendar.DAY_OF_MONTH, 1);
            }
        }

        @Override public int getCount() { return dani.size(); }

        @Override public RemoteViews getViewAt(int i) {
            RemoteViews r = new RemoteViews(c.getPackageName(), R.layout.widget_danas_dan);
            if (i >= dani.size()) return r;
            boolean svijetla = DanasWidget.pozadina(c, widget) == DanasWidget.SVIJETLA;
            int tekst = svijetla ? Color.parseColor("#1F2A24") : Color.WHITE;
            String dat = dani.get(i);
            boolean jeDanas = dat.equals(ymd(Calendar.getInstance()));

            r.setTextViewText(R.id.d_broj, String.valueOf(Integer.parseInt(dat.substring(8))));
            if (jeDanas) {
                r.setInt(R.id.d_broj, "setBackgroundResource", R.drawable.widget_dan_danas);
                r.setTextColor(R.id.d_broj, Color.WHITE);
            } else {
                r.setInt(R.id.d_broj, "setBackgroundResource", 0);
                r.setTextColor(R.id.d_broj, uMjesecu.get(i) ? tekst : (tekst & 0x00FFFFFF) | 0x55000000);
            }

            JSONArray dog = poDanima.optJSONArray(dat);
            int n = dog == null ? 0 : dog.length();
            boolean kasni = false;
            for (int t = 0; t < TOCKE.length; t++) {
                JSONObject e = t < n ? dog.optJSONObject(t) : null;
                r.setViewVisibility(TOCKE[t], e == null ? View.GONE : View.VISIBLE);
                if (e != null) r.setTextColor(TOCKE[t], DanasWidget.posvijetli(boja(e.optString("boja")), svijetla));
            }
            for (int t = 0; t < n; t++) { JSONObject e = dog.optJSONObject(t); if (e != null && e.optBoolean("kasni")) kasni = true; }
            r.setViewVisibility(R.id.d_vise, n > TOCKE.length ? View.VISIBLE : View.GONE);
            r.setTextColor(R.id.d_vise, (tekst & 0x00FFFFFF) | 0x99000000);
            r.setInt(R.id.d_celija, "setBackgroundResource", n == 0 ? 0 : kasni ? R.drawable.widget_dan_kasni : svijetla ? R.drawable.widget_dan_svijetli : R.drawable.widget_dan_tamni);
            r.setOnClickFillInIntent(R.id.d_celija, new Intent().putExtra(DanasWidgetDan.EXTRA_DATUM, dat));
            return r;
        }

        private static int boja(String hex) {
            try { return Color.parseColor(hex); } catch (Exception e) { return Color.parseColor("#15803D"); }
        }

        @Override public RemoteViews getLoadingView() { return null; }
        @Override public int getViewTypeCount() { return 1; }
        @Override public long getItemId(int i) { return i < dani.size() ? Long.parseLong(dani.get(i).replace("-", "")) : i; }
        @Override public boolean hasStableIds() { return true; }
    }
}
