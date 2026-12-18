#!/usr/bin/env bash
set -euo pipefail
SDK="${ANDROID_SDK_ROOT:-${ANDROID_HOME:?Configure ANDROID_HOME}}"
BT="$SDK/build-tools/34.0.0"
PLATFORM="$SDK/platforms/android-34/android.jar"
rm -rf build/classes build/dex
mkdir -p build/classes build/dex
"$BT/aapt2" compile --dir app/src/main/res -o build/resources.zip
"$BT/aapt2" link -o build/resources.apk -I "$PLATFORM" --manifest app/src/main/AndroidManifest.xml build/resources.zip
javac -encoding UTF-8 -source 8 -target 8 -classpath "$PLATFORM" -d build/classes $(find app/src/main/java -name '*.java')
jar cf build/classes.jar -C build/classes .
"$BT/d8" --min-api 24 --lib "$PLATFORM" --output build/dex build/classes.jar
cp build/resources.apk build/unsigned.apk
(cd build/dex && zip -q ../unsigned.apk classes.dex)
"$BT/zipalign" -f 4 build/unsigned.apk build/aligned.apk
KEYSTORE="${MIDIA_KEYSTORE:-build/test-signing.jks}"
if [[ ! -f "$KEYSTORE" ]]; then
  keytool -genkeypair -keystore "$KEYSTORE" -storepass android -keypass android -alias midiatvtest -dname 'CN=MidiaTV Test' -keyalg RSA -keysize 2048 -validity 3650 -storetype JKS -noprompt
fi
"$BT/apksigner" sign --ks "$KEYSTORE" --ks-key-alias "${MIDIA_KEY_ALIAS:-midiatvtest}" --ks-pass "pass:${MIDIA_STORE_PASS:-android}" --key-pass "pass:${MIDIA_KEY_PASS:-android}" --out build/MidiaTV_Player_1.1_Beta.apk build/aligned.apk
"$BT/apksigner" verify --verbose build/MidiaTV_Player_1.1_Beta.apk
"$BT/aapt" dump badging build/MidiaTV_Player_1.1_Beta.apk
sha256sum build/MidiaTV_Player_1.1_Beta.apk > build/SHA256.txt
