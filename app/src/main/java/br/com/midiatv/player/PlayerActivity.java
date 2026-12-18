package br.com.midiatv.player;
import android.app.Activity;
import android.app.AlertDialog;
import android.app.role.RoleManager;
import android.content.Intent;
import android.content.SharedPreferences;
import android.graphics.Color;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import android.os.SystemClock;
import android.provider.Settings;
import android.view.KeyEvent;
import android.view.View;
import android.view.WindowManager;
import android.webkit.*;
import android.widget.*;
import android.net.ConnectivityManager;
import android.net.Network;
import android.net.NetworkCapabilities;

public final class PlayerActivity extends Activity {
 private static final String HOST="p01--velkron-online--mql6sxcwcwzb.code.run";
 private static final String URL="https://"+HOST+"/player.html";
 private final Handler handler=new Handler(Looper.getMainLooper());
 private FrameLayout root;
 private WebView web;
 private LinearLayout error;
 private SharedPreferences prefs;
 private ConnectivityManager connectivity;
 private ConnectivityManager.NetworkCallback callback;
 private boolean failed=false,destroyed=false,foreground=false,menu=false,loading=false;
 private long loadStarted=0;
 private static final long LOAD_TIMEOUT=60000L, HEALTH_TIMEOUT=120000L;
 private int retryDelay=3000;
 private long lastHealth=0;
 private long webGeneration=0;
 private final Runnable retry=()->{if(!destroyed&&foreground&&failed&&web!=null)loadPlayer();};
 private long now(){return SystemClock.elapsedRealtime();}
 private void loadPlayer(){if(destroyed||web==null)return;handler.removeCallbacks(retry);failed=false;loading=true;loadStarted=now();lastHealth=0;web.loadUrl(URL);}
 private void networkReady(){if(!destroyed&&failed&&foreground){handler.removeCallbacks(retry);handler.postDelayed(retry,1200);}}
 private final Runnable health=new Runnable(){public void run(){
  if(destroyed)return;
  if(foreground&&web!=null){
   if(loading&&now()-loadStarted>LOAD_TIMEOUT){web.stopLoading();problem();}
   else if(!failed&&!loading){
    if(lastHealth>0&&now()-lastHealth>HEALTH_TIMEOUT){rebuild();}
    else {final long gen=webGeneration;web.evaluateJavascript("document.readyState",v->{if(!destroyed&&gen==webGeneration&&!failed&&!loading&&v!=null&&!"null".equals(v))lastHealth=now();});}
   }
  }
  handler.postDelayed(this,15000);
 }};
 @Override public void onCreate(Bundle state){super.onCreate(state);prefs=getSharedPreferences("player",MODE_PRIVATE);
  getWindow().addFlags(WindowManager.LayoutParams.FLAG_KEEP_SCREEN_ON);
  root=new FrameLayout(this);root.setBackgroundColor(Color.rgb(8,15,25));setContentView(root);buildWeb();immersive();
  connectivity=(ConnectivityManager)getSystemService(CONNECTIVITY_SERVICE);
  if(connectivity!=null){callback=new ConnectivityManager.NetworkCallback(){@Override public void onAvailable(Network n){handler.post(()->networkReady());}
   @Override public void onCapabilitiesChanged(Network n,NetworkCapabilities caps){if(caps.hasCapability(NetworkCapabilities.NET_CAPABILITY_VALIDATED))handler.post(()->networkReady());}
  };try{connectivity.registerDefaultNetworkCallback(callback);}catch(RuntimeException ignored){callback=null;}}
  handler.postDelayed(health,15000);
 }
 private void immersive(){getWindow().getDecorView().setSystemUiVisibility(View.SYSTEM_UI_FLAG_IMMERSIVE_STICKY|View.SYSTEM_UI_FLAG_FULLSCREEN|View.SYSTEM_UI_FLAG_HIDE_NAVIGATION|View.SYSTEM_UI_FLAG_LAYOUT_STABLE|View.SYSTEM_UI_FLAG_LAYOUT_FULLSCREEN|View.SYSTEM_UI_FLAG_LAYOUT_HIDE_NAVIGATION);}
 @Override public void onWindowFocusChanged(boolean focus){super.onWindowFocusChanged(focus);if(focus&&!menu)immersive();}
 private boolean allowed(Uri u){return u!=null&&"https".equals(u.getScheme())&&HOST.equalsIgnoreCase(u.getHost())&&(u.getPort()==-1||u.getPort()==443)&&u.getUserInfo()==null;}
 private void buildWeb(){webGeneration++;web=new WebView(this);web.setBackgroundColor(Color.rgb(8,15,25));web.setFocusable(true);web.setFocusableInTouchMode(true);web.setOverScrollMode(View.OVER_SCROLL_NEVER);
  WebSettings s=web.getSettings();s.setJavaScriptEnabled(true);s.setTextZoom(100);s.setSupportZoom(false);s.setDomStorageEnabled(true);s.setMediaPlaybackRequiresUserGesture(false);s.setAllowFileAccess(false);s.setAllowContentAccess(false);s.setMixedContentMode(WebSettings.MIXED_CONTENT_NEVER_ALLOW);s.setCacheMode(WebSettings.LOAD_DEFAULT);s.setSupportMultipleWindows(false);s.setJavaScriptCanOpenWindowsAutomatically(false);
  CookieManager.getInstance().setAcceptCookie(true);CookieManager.getInstance().setAcceptThirdPartyCookies(web,false);
  if(Build.VERSION.SDK_INT>=26)s.setSafeBrowsingEnabled(true);
  if(Build.VERSION.SDK_INT>=24){ServiceWorkerWebSettings sw=ServiceWorkerController.getInstance().getServiceWorkerWebSettings();sw.setAllowFileAccess(false);sw.setAllowContentAccess(false);}
  web.setWebChromeClient(new WebChromeClient());
  web.setWebViewClient(new WebViewClient(){
   @Override public boolean shouldOverrideUrlLoading(WebView v,WebResourceRequest r){return !allowed(r.getUrl());}
   @Override public boolean shouldOverrideUrlLoading(WebView v,String u){return !allowed(Uri.parse(u));}
   @Override public void onReceivedError(WebView v,WebResourceRequest r,WebResourceError e){if(v==web&&r.isForMainFrame())problem();}
   @Override public void onReceivedHttpError(WebView v,WebResourceRequest r,WebResourceResponse e){if(v==web&&r.isForMainFrame()&&e.getStatusCode()>=400)problem();}
   @Override public void onPageStarted(WebView v,String url,android.graphics.Bitmap icon){if(v==web&&allowed(Uri.parse(url))){failed=false;loading=true;loadStarted=now();lastHealth=0;}}
   @Override public void onPageFinished(WebView v,String url){if(v==web&&!failed&&allowed(Uri.parse(url))){loading=false;handler.removeCallbacks(retry);retryDelay=3000;lastHealth=now();hideError();}if(!menu)immersive();}
   @Override public boolean onRenderProcessGone(WebView v,RenderProcessGoneDetail detail){if(Build.VERSION.SDK_INT>=26){if(v==web)rebuild();else v.destroy();return true;}return false;}
  });
  root.addView(web,0,new FrameLayout.LayoutParams(-1,-1));loadPlayer();web.requestFocus();
 }
 private void problem(){if(destroyed||failed)return;failed=true;loading=false;lastHealth=0;showError();handler.removeCallbacks(retry);handler.postDelayed(retry,retryDelay);retryDelay=Math.min(60000,retryDelay*2);}
 private void rebuild(){if(destroyed)return;handler.removeCallbacks(retry);lastHealth=0;if(web!=null){root.removeView(web);web.destroy();web=null;}failed=false;buildWeb();}
 private void showError(){if(error!=null)return;error=new LinearLayout(this);error.setOrientation(LinearLayout.VERTICAL);error.setGravity(android.view.Gravity.CENTER);error.setBackgroundColor(Color.rgb(8,15,25));error.setPadding(32,32,32,32);TextView t=new TextView(this);t.setText("MídiaTV\nReconectando ao servidor…");t.setTextSize(27);t.setTextColor(Color.WHITE);t.setGravity(android.view.Gravity.CENTER);error.addView(t);Button b=new Button(this);b.setText("Tentar novamente");b.setOnClickListener(v->{handler.removeCallbacks(retry);if(web!=null)loadPlayer();});error.addView(b);Button c=new Button(this);c.setText("Configurações");c.setOnClickListener(v->openMenu());error.addView(c);root.addView(error,new FrameLayout.LayoutParams(-1,-1));b.requestFocus();}
 private void hideError(){if(error!=null){root.removeView(error);error=null;}if(web!=null)web.requestFocus();}
 private void openMenu(){if(menu)return;menu=true;String auto=prefs.getBoolean("autoboot",true)?"Desativar tentativa de início automático":"Ativar tentativa de início automático";AlertDialog d=new AlertDialog.Builder(this).setTitle("MídiaTV Player 1.1 Beta").setItems(new String[]{"Voltar à reprodução","Recarregar player",auto,"Configurar como tela inicial (TV dedicada)","Configurações do Android","Sair do player"},(dialog,which)->{switch(which){case 1:if(web!=null)loadPlayer();break;case 2:prefs.edit().putBoolean("autoboot",!prefs.getBoolean("autoboot",true)).apply();break;case 3:chooseHome();break;case 4:startActivity(new Intent(Settings.ACTION_SETTINGS));break;case 5:finish();break;}}).setOnDismissListener(v->{menu=false;immersive();}).create();d.show();}
 private void chooseHome(){new AlertDialog.Builder(this).setTitle("TV dedicada").setMessage("Se o equipamento permitir, selecione MídiaTV como aplicativo de tela inicial. O aparelho passará a abrir o player ao voltar para Home ou ligar. Você pode voltar ao launcher original nas configurações do Android.").setNegativeButton("Cancelar",null).setPositiveButton("Configurar",(d,w)->{try{if(Build.VERSION.SDK_INT>=29){RoleManager rm=getSystemService(RoleManager.class);if(rm!=null&&rm.isRoleAvailable(RoleManager.ROLE_HOME)&&!rm.isRoleHeld(RoleManager.ROLE_HOME)){startActivityForResult(rm.createRequestRoleIntent(RoleManager.ROLE_HOME),10);return;}}startActivity(new Intent(Settings.ACTION_HOME_SETTINGS));}catch(RuntimeException e){Toast.makeText(this,"Este equipamento não oferece esta opção. Consulte a configuração de inicialização do fabricante.",Toast.LENGTH_LONG).show();}}).show();}
 @Override public void onBackPressed(){openMenu();}
 @Override public boolean onKeyDown(int key,KeyEvent event){if(key==KeyEvent.KEYCODE_MENU){openMenu();return true;}return super.onKeyDown(key,event);}
 @Override protected void onResume(){super.onResume();foreground=true;if(web!=null){web.onResume();web.resumeTimers();}if(failed){handler.removeCallbacks(retry);handler.postDelayed(retry,1000);}if(loading)loadStarted=now();else if(!failed)lastHealth=now();immersive();}
 @Override protected void onPause(){foreground=false;handler.removeCallbacks(retry);if(web!=null){web.onPause();web.pauseTimers();}super.onPause();}
 @Override protected void onDestroy(){destroyed=true;handler.removeCallbacksAndMessages(null);if(connectivity!=null&&callback!=null)try{connectivity.unregisterNetworkCallback(callback);}catch(RuntimeException ignored){}if(web!=null){root.removeView(web);web.destroy();web=null;}super.onDestroy();}
}
