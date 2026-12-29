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
 * Postavke widgeta "AgroLog danas" (⚙ na widgetu, ili dugi pritisak → Postavke widgeta): pozadina svijetla, tamna ili prozirna.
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
        TextView naslov = new TextView(this);
        naslov.setText("Pozadina widgeta");
        naslov.setTextSize(18);
        naslov.setTextColor(Color.parseColor("#033728"));
        naslov.setPadding(0, 0, 0, (int) (12 * dp));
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

    private void spremi(int izbor) {
        getSharedPreferences(DanasWidget.PREFS, Context.MODE_PRIVATE).edit().putInt("pozadina_" + widgetId, izbor).apply();
        DanasWidget.prikaziSve(this, DanasWidget.procitajSpremljeno(this));
        DanasWidget.osvjezi(this);
        setResult(RESULT_OK, new Intent().putExtra(AppWidgetManager.EXTRA_APPWIDGET_ID, widgetId));
        finish();
    }
}
