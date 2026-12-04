import { useEffect, useState } from "react";
import { AccessibilityInfo, Animated, Image, Platform, Pressable, StyleSheet, View } from "react-native";
import * as SecureStore from "expo-secure-store";
import { Btn, c, s, T } from "./ui";
import { images } from "./theme";

const journeys = {
  Customer: [
    { title: "Go anywhere with Gara", body: "Find a ride that fits your day, from everyday trips to executive travel.", image: images.taxiCar },
    { title: "Send with confidence", body: "Book a package pickup and follow every step through delivery.", image: images.van },
    { title: "Everything in one place", body: "Manage bookings, view trip activity, and stay in control from your profile.", image: images.rideCar },
  ],
  Pilot: [
    { title: "Deliver with Gara", body: "Accept available package requests and follow your priority delivery queue.", image: images.bike },
    { title: "Verify every handover", body: "Confirm pickup details and capture proof when a package reaches its recipient.", image: images.packageBanner },
    { title: "Handle every outcome", body: "Report failed deliveries and manage returns when required.", image: images.van },
  ],
  "Mobility Partner": [
    { title: "Drive with Gara", body: "Go online and accept passenger requests that fit your availability.", image: images.taxiCar },
    { title: "Keep trips moving", body: "Confirm passenger pickup and complete each ride from your trip workspace.", image: images.car },
    { title: "Grow with every trip", body: "See your earnings and keep vehicle compliance in view.", image: images.rideCar },
  ],
  "Service Partner": [
    { title: "Welcome customers", body: "Assist customers with ride and package bookings from your service desk.", image: images.taxiCar },
    { title: "Manage client requests", body: "Track bookings and help customers follow their journeys.", image: images.packageBanner },
    { title: "See your commission", body: "Keep your service activity and earnings together.", image: images.promoCode },
  ],
};

export function ScreenEntrance({ children }) {
  const [progress] = useState(() => new Animated.Value(1));
  useEffect(() => {
    let mounted = true;
    let animation;
    AccessibilityInfo.isReduceMotionEnabled().then(reduced => {
      if (!mounted || reduced) return;
      progress.setValue(0);
      animation = Animated.timing(progress, { toValue: 1, duration: 230, useNativeDriver: Platform.OS !== "web" });
      animation.start();
    }).catch(() => {});
    return () => { mounted = false; animation?.stop(); };
  }, [progress]);
  return <Animated.View style={[s.group, { gap: 16, opacity: progress }]}>{children}</Animated.View>;
}

export default function Welcome({ onReady, role = "Customer" }) {
  const [step, setStep] = useState(null);
  const slides = journeys[role] || journeys.Customer;
  const key = `gara.welcome.v2.${role}`;
  useEffect(() => {
    let mounted = true;
    async function read() {
      let seen;
      try { seen = Platform.OS === "web" ? globalThis.localStorage.getItem(key) : await SecureStore.getItemAsync(key); } catch {}
      const replay = Platform.OS === "web" && globalThis.location?.search.includes("onboarding=1");
      if (mounted) {
        if (seen && !replay) onReady?.();
        else setStep(0);
      }
    }
    read();
    return () => { mounted = false; };
  }, [onReady, key]);
  async function finish() {
    setStep(null);
    onReady?.();
    try {
      if (Platform.OS === "web") globalThis.localStorage.setItem(key, "1");
      else await SecureStore.setItemAsync(key, "1");
    } catch {}
  }
  if (step === null) return null;
  const slide = slides[step];
  return <View style={welcome.root}>
    <View style={welcome.hero}>
      <View style={s.between}><T bold size={24} color={c.primary}>gara.</T><T semi size={12} color={c.white}>{role === "Customer" ? "YOUR JOURNEY" : role.toUpperCase()}</T></View>
      <ScreenEntrance key={`${role}-${step}`}>
        <Image accessible={false} source={slide.image} resizeMode="contain" style={welcome.image} />
      </ScreenEntrance>
    </View>
    <View style={welcome.sheet}>
      <View style={welcome.handle} />
      <ScreenEntrance key={`copy-${role}-${step}`}>
        <T bold size={31} style={welcome.title}>{slide.title}</T>
        <T size={15} color={c.muted} style={welcome.body}>{slide.body}</T>
      </ScreenEntrance>
      <View style={welcome.dots}>{slides.map((item, index) => <View key={item.title} style={[welcome.dot, index === step && welcome.activeDot]} />)}</View>
      <View style={s.row}>
        <Pressable accessibilityRole="button" onPress={finish} style={welcome.skip}><T semi color={c.muted}>Skip</T></Pressable>
        <Btn style={{ flex: 1 }} onPress={step === slides.length - 1 ? finish : () => setStep(step + 1)}>{step === slides.length - 1 ? "Get started" : "Next"}</Btn>
      </View>
    </View>
  </View>;
}

const welcome = StyleSheet.create({
  root: { flex: 1, backgroundColor: c.ink },
  hero: { flex: 1, minHeight: 320, padding: 24, justifyContent: "space-between" },
  image: { width: "100%", height: 270, marginTop: 20 },
  sheet: { backgroundColor: c.white, borderTopLeftRadius: 32, borderTopRightRadius: 32, padding: 26, gap: 20, minHeight: 300 },
  handle: { width: 42, height: 4, borderRadius: 2, backgroundColor: c.border, alignSelf: "center" },
  title: { textAlign: "center" },
  body: { textAlign: "center", lineHeight: 23 },
  dots: { flexDirection: "row", justifyContent: "center", gap: 7 },
  dot: { width: 7, height: 7, borderRadius: 4, backgroundColor: c.border },
  activeDot: { width: 24, backgroundColor: c.primary },
  skip: { minHeight: 48, paddingHorizontal: 15, justifyContent: "center" },
});
