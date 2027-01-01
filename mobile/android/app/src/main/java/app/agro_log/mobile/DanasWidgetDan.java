package app.agro_log.mobile;

import android.app.Activity;
import android.appwidget.AppWidgetManager;
import android.content.Intent;
import android.graphics.Color;
import android.graphics.Typeface;
import android.graphics.drawable.GradientDrawable;
import android.net.Uri;
import android.os.Bundle;
import android.view.Gravity;
import android.view.View;
import android.widget.LinearLayout;
import android.widget.ScrollView;
import android.widget.TextView;
import java.util.Calendar;
import org.json.JSONArray;
import org.json.JSONObject;

/**
 * Mali prozor iz kalendara u widgetu: što je taj dan upisano ili planirano (prskanje, gnojidba, berba, rokovi...),
 * svaki posao s crtom u boji kategorije (isprekidano = planirano). Dodir na posao otvara ga u aplikaciji;
 * "Otvori kalendar" otvara taj mjesec. Ništa se ne upisuje iz prozora.
 */
public final class DanasWidgetDan extends Activity {
    static final String EXTRA_DATUM = "datum";
    private static final String[] DANI = {"nedjelja", "ponedjeljak", "utorak", "srijeda", "četvrtak", "petak", "subota"};
    private static final int ZELENA = Color.parseColor("#033728");

    @Override protected void onCreate(Bundle state) {
        super.onCreate(state);
        int widget = getIntent().getIntExtra(AppWidgetManager.EXTRA_APPWIDGET_ID, AppWidgetManager.INVALID_APPWIDGET_ID);
        String datum = getIntent().getStringExtra(EXTRA_DATUM);
        if (datum == null || !datum.matches("\\d{4}-\\d{2}-\\d{2}")) { finish(); return; }

        LinearLayout k = new LinearLayout(this);
        k.setOrientation(LinearLayout.VERTICAL);
        k.setPadding(dp(20), dp(18), dp(20), dp(10));

        String[] d = datum.split("-");
        Calendar c = Calendar.getInstance();
        c.set(Integer.parseInt(d[0]), Integer.parseInt(d[1]) - 1, Integer.parseInt(d[2]));
        String dan = DANI[c.get(Calendar.DAY_OF_WEEK) - 1];
        k.addView(tekst(Character.toUpperCase(dan.charAt(0)) + dan.substring(1) + " " + d[2] + "." + d[1] + "." + d[0] + ".", 19, true, ZELENA));

        JSONObject kal = DanasKalendarServis.spremljeno(this, widget);
        JSONArray dog = kal != null && kal.optJSONObject("dani") != null ? kal.optJSONObject("dani").optJSONArray(datum) : null;
        int n = dog == null ? 0 : dog.length();
        if (n == 0) {
            TextView p = tekst("Za ovaj dan nema upisanih ni planiranih poslova.", 15, false, Color.parseColor("#6B7C72"));
            p.setPadding(0, dp(12), 0, dp(4));
            k.addView(p);
        }
        for (int i = 0; i < n; i++) {
            JSONObject e = dog.optJSONObject(i);
            if (e != null) k.addView(red(e));
        }

        LinearLayout gumbi = new LinearLayout(this);
        gumbi.setGravity(Gravity.END);
        gumbi.setPadding(0, dp(14), 0, dp(6));
        TextView zatvori = gumb("Zatvori", ZELENA, Color.WHITE);
        zatvori.setOnClickListener(v -> finish());
        TextView kalendar = gumb("Otvori kalendar", Color.WHITE, ZELENA);
        ((LinearLayout.LayoutParams) kalendar.getLayoutParams()).setMarginStart(dp(10));
        String mjesec = datum.substring(0, 7);
        kalendar.setOnClickListener(v -> otvori(NavigationPolicy.ORIGIN + "/kalendar?mjesec=" + mjesec));
        gumbi.addView(zatvori);
        gumbi.addView(kalendar);
        k.addView(gumbi);

        ScrollView s = new ScrollView(this);
        s.addView(k);
        setContentView(s);
        getWindow().setLayout(Math.min(getResources().getDisplayMetrics().widthPixels - dp(24), dp(420)), LinearLayout.LayoutParams.WRAP_CONTENT);
    }

    /** Posao: crta u boji kategorije (isprekidana za plan), naslov, opis, oznaka "planirano"/"kasni". */
    private View red(JSONObject e) {
        int boja;
        try { boja = Color.parseColor(e.optString("boja")); } catch (Exception x) { boja = ZELENA; }
        boolean plan = e.optBoolean("plan"), kasni = e.optBoolean("kasni");

        LinearLayout r = new LinearLayout(this);
        r.setOrientation(LinearLayout.HORIZONTAL);
        LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(-1, -2);
        lp.topMargin = dp(8);
        r.setLayoutParams(lp);
        GradientDrawable podloga = new GradientDrawable();
        podloga.setColor((boja & 0x00FFFFFF) | 0x14000000);
        podloga.setCornerRadius(dp(8));
        r.setBackground(podloga);

        View crta = new View(this);
        GradientDrawable g = new GradientDrawable();
        g.setCornerRadius(dp(2));
        if (plan) { g.setColor(Color.WHITE); g.setStroke(dp(2), boja, dp(4), dp(3)); } else g.setColor(boja);
        crta.setBackground(g);
        r.addView(crta, new LinearLayout.LayoutParams(dp(4), -1));

        LinearLayout t = new LinearLayout(this);
        t.setOrientation(LinearLayout.VERTICAL);
        t.setPadding(dp(10), dp(8), dp(10), dp(8));
        t.addView(tekst(e.optString("naslov"), 15, true, Color.parseColor("#1F2A24")));
        String opis = e.optString("opis");
        if (!opis.isEmpty()) t.addView(tekst(opis, 13, false, Color.parseColor("#6B7C72")));
        if (plan || kasni) t.addView(tekst(kasni ? "kasni" : "planirano", 12, true, kasni ? Color.parseColor("#B91C1C") : boja));
        r.addView(t, new LinearLayout.LayoutParams(0, -2, 1));

        String url = e.isNull("url") ? "" : e.optString("url");
        if (NavigationPolicy.isInternal(url)) {
            r.setClickable(true);
            r.setOnClickListener(v -> otvori(url));
        }
        return r;
    }

    private void otvori(String url) {
        startActivity(new Intent(this, MainActivity.class).setAction(Intent.ACTION_VIEW).setData(Uri.parse(url))
            .addFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TOP));
        finish();
    }

    private TextView tekst(String t, int sp, boolean bold, int boja) {
        TextView v = new TextView(this);
        v.setText(t);
        v.setTextSize(sp);
        v.setTextColor(boja);
        if (bold) v.setTypeface(v.getTypeface(), Typeface.BOLD);
        return v;
    }

    private TextView gumb(String t, int boja, int podloga) {
        TextView g = tekst(t, 14, true, boja);
        g.setGravity(Gravity.CENTER);
        g.setPadding(dp(16), dp(9), dp(16), dp(9));
        GradientDrawable p = new GradientDrawable();
        p.setColor(podloga);
        p.setStroke(dp(1), ZELENA);
        p.setCornerRadius(dp(18));
        g.setBackground(p);
        g.setClickable(true);
        g.setLayoutParams(new LinearLayout.LayoutParams(-2, -2));
        return g;
    }

    private int dp(int v) { return Math.round(v * getResources().getDisplayMetrics().density); }
}
