package app.agro_log.mobile;

import android.app.Activity;
import android.appwidget.AppWidgetManager;
import android.content.Context;
import android.content.Intent;
import android.graphics.Color;
import android.os.Bundle;
import android.view.Gravity;
import android.widget.Button;
import android.widget.LinearLayout;
import android.widget.TextView;

/**
 * Postavke widgeta "AgroLog danas" / "AgroLog kalendar" (⚙ na widgetu, ili dugi pritisak → Postavke widgeta):
 * prikaz (popis s klizačem ili mjesečni kalendar) i pozadina svijetla, tamna ili prozirna.
 * Služi i kao configure aktivnost (vraća RESULT_OK s ID-em widgeta).
 */
public class DanasWidgetPostavke extends Activity {
    private int widgetId = AppWidgetManager.INVALID_APPWIDGET_ID;

    @Override protected void onCreate(Bundle state) {
        super.onCreate(state);
        widgetId = getIntent().getIntExtra(AppWidgetManager.EXTRA_APPWIDGET_ID, AppWidgetManager.INVALID_APPWIDGET_ID);
        setResult(RESULT_CANCELED, new Intent().putExtra(AppWidgetManager.EXTRA_APPWIDGET_ID, widgetId));
        if (widgetId == AppWidgetManager.INVALID_APPWIDGET_ID) { finish(); return; }

        float dp = getResources().getDisplayMetrics().density;
        LinearLayout k = new LinearLayout(this);
        k.setOrientation(LinearLayout.VERTICAL);
        k.setPadding((int) (24 * dp), (int) (20 * dp), (int) (24 * dp), (int) (16 * dp));
        // prikaz: samo veliki widget (mali 2×2 ima samo brojke)
        AppWidgetManager am = AppWidgetManager.getInstance(this);
        android.appwidget.AppWidgetProviderInfo info = am.getAppWidgetInfo(widgetId);
        boolean veliki = info == null || info.provider == null || !DanasWidgetMali.class.getName().equals(info.provider.getClassName());
        if (veliki) {
            k.addView(naslov("Prikaz", dp));
            boolean kal = DanasWidget.kalendar(this, widgetId);
            String[] prikazi = {"Popis (svi radovi, pomicanje prstom)", "Kalendar (mjesec, dodir na dan)"};
            for (int i = 0; i < prikazi.length; i++) {
                final boolean izborKal = i == 1;
                Button b = new Button(this);
                b.setText((izborKal == kal ? "✓ " : "") + prikazi[i]);
                b.setAllCaps(false);
                b.setGravity(Gravity.CENTER);
                b.setOnClickListener(v -> {
                    getSharedPreferences(DanasWidget.PREFS, Context.MODE_PRIVATE).edit().putBoolean("prikaz_" + widgetId, izborKal).putInt("mjesec_" + widgetId, 0).apply();
                    spremi(DanasWidget.pozadina(this, widgetId));
                });
                k.addView(b, new LinearLayout.LayoutParams(-1, -2));
            }
        }
        TextView naslov = naslov("Pozadina widgeta", dp);
        if (veliki) naslov.setPadding(0, (int) (16 * dp), 0, (int) (12 * dp));
        k.addView(naslov);

        int trenutna = DanasWidget.pozadina(this, widgetId);
        String[] nazivi = {"Svijetla", "Tamna", "Prozirna"};
        for (int i = 0; i < nazivi.length; i++) {
            final int izbor = i;
            Button b = new Button(this);
            b.setText((i == trenutna ? "✓ " : "") + nazivi[i]);
            b.setAllCaps(false);
            b.setGravity(Gravity.CENTER);
            b.setOnClickListener(v -> spremi(izbor));
            k.addView(b, new LinearLayout.LayoutParams(-1, -2));
        }
        setContentView(k);
    }

    private TextView naslov(String t, float dp) {
        TextView n = new TextView(this);
        n.setText(t);
        n.setTextSize(18);
        n.setTextColor(Color.parseColor("#033728"));
        n.setPadding(0, 0, 0, (int) (12 * dp));
        return n;
    }

    private void spremi(int izbor) {
        getSharedPreferences(DanasWidget.PREFS, Context.MODE_PRIVATE).edit().putInt("pozadina_" + widgetId, izbor).apply();
        DanasWidget.prikaziSve(this, DanasWidget.procitajSpremljeno(this));
        DanasWidget.osvjezi(this);
        setResult(RESULT_OK, new Intent().putExtra(AppWidgetManager.EXTRA_APPWIDGET_ID, widgetId));
        finish();
    }
}
