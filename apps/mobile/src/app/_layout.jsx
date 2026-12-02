import { Stack } from "expo-router";
import { useFonts } from "expo-font";
import { View, ActivityIndicator } from "react-native";

export default function Layout() {
  const [fontsLoaded, fontError] = useFonts({
    "DMSans-Regular": require("../../assets/fonts/DMSans-Regular.ttf"),
    "DMSans-Medium": require("../../assets/fonts/DMSans-Medium.ttf"),
    "DMSans-SemiBold": require("../../assets/fonts/DMSans-SemiBold.ttf"),
    "DMSans-Bold": require("../../assets/fonts/DMSans-Bold.ttf"),
    "DMSans-ExtraBold": require("../../assets/fonts/DMSans-ExtraBold.ttf"),
  });

  if (!fontsLoaded && !fontError) {
    return (
      <View
        style={{
          flex: 1,
          alignItems: "center",
          justifyContent: "center",
          backgroundColor: "#F4F4F4",
        }}
      >
        <ActivityIndicator size="large" color="#FFCA20" />
      </View>
    );
  }

  return <Stack screenOptions={{ headerShown: false }} />;
}
