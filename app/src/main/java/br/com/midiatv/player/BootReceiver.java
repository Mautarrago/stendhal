package br.com.midiatv.player;
import android.content.BroadcastReceiver;
import android.content.Context;
import android.content.Intent;
public final class BootReceiver extends BroadcastReceiver {
 @Override public void onReceive(Context context,Intent intent){
  if(!Intent.ACTION_BOOT_COMPLETED.equals(intent.getAction()))return;
  if(!context.getSharedPreferences("player",0).getBoolean("autoboot",true))return;
  try{context.startActivity(new Intent(context,PlayerActivity.class).addFlags(Intent.FLAG_ACTIVITY_NEW_TASK));}
  catch(RuntimeException ignored){/* Android may require default Home role or managed kiosk. */}
 }
}
