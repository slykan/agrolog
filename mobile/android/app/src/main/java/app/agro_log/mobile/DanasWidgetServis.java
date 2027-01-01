package app.agro_log.mobile;

import android.appwidget.AppWidgetManager;
import android.content.Context;
import android.content.Intent;
import android.graphics.Color;
import android.net.Uri;
import android.view.View;
import android.widget.RemoteViews;
import android.widget.RemoteViewsService;
import java.util.ArrayList;
import java.util.List;
import org.json.JSONArray;
import org.json.JSONObject;

/**
 * Popis s klizačem za widget "AgroLog danas": naslov RADOVI pa svi planirani poslovi, naslov KARENCA pa karence.
 * Čita zadnji odgovor /widget/danas koji je DanasWidget spremio; dodir na red otvara adresu u aplikaciji.
 */
public final class DanasWidgetServis extends RemoteViewsService {
    @Override public RemoteViewsFactory onGetViewFactory(Intent intent) {
        return new Tvornica(getApplicationContext(), intent.getIntExtra(AppWidgetManager.EXTRA_APPWIDGET_ID, 0));
    }

    private static final class Tvornica implements RemoteViewsFactory {
        private final Context c;
        private final int widget;
        /** Redovi: JSONObject posla/karence, ili String = naslov odjeljka. */
        private final List<Object> redovi = new ArrayList<>();
        private final List<Boolean> karenca = new ArrayList<>();

        Tvornica(Context c, int widget) { this.c = c; this.widget = widget; }

        @Override public void onCreate() {}
        @Override public void onDestroy() {}

        @Override public void onDataSetChanged() {
            redovi.clear();
            karenca.clear();
            JSONObject d = DanasWidget.procitajSpremljeno(c);
            if (d == null || !d.optBoolean("prijavljen")) return;
            JSONArray r = d.optJSONArray("radovi");
            JSONArray k = d.optJSONArray("karence");
            if (r != null && r.length() > 0) {
                dodaj("RADOVI · " + r.length(), false);
                for (int i = 0; i < r.length(); i++) dodaj(r.optJSONObject(i), false);
            }
            if (k != null && k.length() > 0) {
                dodaj("KARENCA (NE BRATI)", true);
                for (int i = 0; i < k.length(); i++) dodaj(k.optJSONObject(i), true);
            }
        }

        private void dodaj(Object o, boolean jeKarenca) {
            if (o == null) return;
            redovi.add(o);
            karenca.add(jeKarenca);
        }

        @Override public int getCount() { return redovi.size(); }

        @Override public RemoteViews getViewAt(int i) {
            boolean svijetla = DanasWidget.pozadina(c, widget) == DanasWidget.SVIJETLA;
            int sivo = DanasWidget.sivo(svijetla);
            if (i >= redovi.size()) return new RemoteViews(c.getPackageName(), R.layout.widget_danas_odjeljak);
            Object o = redovi.get(i);
            if (o instanceof String) {
                RemoteViews h = new RemoteViews(c.getPackageName(), R.layout.widget_danas_odjeljak);
                h.setTextViewText(R.id.odjeljak, (String) o);
                h.setTextColor(R.id.odjeljak, sivo);
                return h;
            }
            JSONObject r = (JSONObject) o;
            boolean jeKarenca = karenca.get(i);
            RemoteViews v = new RemoteViews(c.getPackageName(), R.layout.widget_danas_red);
            v.setInt(R.id.red, "setBackgroundResource", svijetla ? R.drawable.widget_red_svijetli : R.drawable.widget_red_tamni);
            v.setInt(R.id.red_crta, "setBackgroundResource", DanasWidget.crta(r.optString("boja")));
            v.setTextViewText(R.id.red_naslov, r.optString("naslov"));
            v.setTextColor(R.id.red_naslov, svijetla ? Color.parseColor("#1F2A24") : Color.WHITE);
            String opis = jeKarenca ? "do " + r.optString("do") : r.optString("opis");
            v.setViewVisibility(R.id.red_opis, opis.isEmpty() ? View.GONE : View.VISIBLE);
            v.setTextViewText(R.id.red_opis, opis);
            v.setTextColor(R.id.red_opis, sivo);
            v.setTextViewText(R.id.red_oznaka, r.optString("oznaka"));
            v.setTextColor(R.id.red_oznaka, DanasWidget.boja(r.optString("boja"), svijetla));
            String url = jeKarenca ? NavigationPolicy.ORIGIN + "/prskanje" : r.optString("url", NavigationPolicy.ORIGIN + "/kalendar");
            if (!NavigationPolicy.isInternal(url)) url = NavigationPolicy.ORIGIN + "/kalendar";
            v.setOnClickFillInIntent(R.id.red_okvir, new Intent().setData(Uri.parse(url)));
            return v;
        }

        @Override public RemoteViews getLoadingView() { return null; }
        @Override public int getViewTypeCount() { return 2; }
        @Override public long getItemId(int i) { return i; }
        @Override public boolean hasStableIds() { return false; }
    }
}
