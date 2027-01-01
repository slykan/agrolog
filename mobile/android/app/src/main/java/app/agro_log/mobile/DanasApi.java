package app.agro_log.mobile;

import android.webkit.CookieManager;
import java.io.ByteArrayOutputStream;
import java.io.InputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.util.List;
import org.json.JSONObject;

/**
 * Podaci za widget "AgroLog danas" (GET /widget/danas). Prijava je ista kao u aplikaciji:
 * kolačići WebViewa iz CookieManagera; obnovljene kolačiće vraća u CookieManager.
 */
final class DanasApi {
    private DanasApi() {}

    /** @return {prijavljen, datum, radovi[], radova, danas, kasni, karence[], karenci, prva_karenca, kalendar} ili null bez mreže */
    static JSONObject podaci() { return podaci(null); }

    /** @param mjesec Y-m za kalendarski prikaz (odgovor ima i kalendar.dani), ili null */
    static JSONObject podaci(String mjesec) {
        HttpURLConnection c = null;
        try {
            CookieManager cm = CookieManager.getInstance();
            c = (HttpURLConnection) new URL(NavigationPolicy.ORIGIN + "/widget/danas" + (mjesec != null && mjesec.matches("\\d{4}-\\d{2}") ? "?mjesec=" + mjesec : "")).openConnection();
            c.setConnectTimeout(10000);
            c.setReadTimeout(15000);
            c.setInstanceFollowRedirects(false);
            c.setRequestProperty("Accept", "application/json");
            c.setRequestProperty("X-AgroLog-Widget", "1");
            c.setRequestProperty("User-Agent", "AgroLogNative/" + BuildConfig.VERSION_NAME + " Android widget");
            String kolacici = cm.getCookie(NavigationPolicy.ORIGIN);
            if (kolacici != null) c.setRequestProperty("Cookie", kolacici);
            int status = c.getResponseCode();
            List<String> novi = c.getHeaderFields().get("Set-Cookie");
            if (novi != null) { for (String k : novi) cm.setCookie(NavigationPolicy.ORIGIN, k); cm.flush(); }
            if (status < 200 || status >= 300) return null;
            try (InputStream in = c.getInputStream(); ByteArrayOutputStream out = new ByteArrayOutputStream()) {
                byte[] b = new byte[8192]; int n;
                while ((n = in.read(b)) > 0) out.write(b, 0, n);
                return new JSONObject(out.toString("UTF-8"));
            }
        } catch (Exception e) {
            return null;
        } finally {
            if (c != null) c.disconnect();
        }
    }
}
