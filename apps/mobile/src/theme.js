import { Platform } from "react-native";

export const c = {
  // Brand & Surfaces (GoCab Signature + Gara Executive Polish)
  primary: "#FFCA20",
  primaryDeep: "#E5B20B",
  primarySoft: "#FFF2C8",
  ink: "#15251F",
  primaryText: "#1B2922",
  charcoal: "#2A2A2A",
  slate: "#454545",
  muted: "#58655E",
  regularText: "#637067",
  subtitle: "#9BA6B8",
  bg: "#F3F4EE",
  bottomSheet: "#F7F7F9",
  white: "#FFFFFF",
  border: "#DBE1D8",
  divider: "#EEEEEE",
  go: "#CCCCCC",

  // Semantic Status Tokens
  success: "#20B149",
  successDeep: "#065C46",
  successBg: "#E8F4F1",
  active: "#3F8FDA",
  activeBg: "#ECF4FB",
  pending: "#FFB400",
  pendingBg: "#FFF2C8",
  schedule: "#7F00FF",
  scheduleBg: "#F2E5FF",
  alert: "#E33528",
  alertBg: "#FEEBEB",
  teal: "#32A284",
  tealDark: "#005841",

  // Aliases for legacy compatibility
  gold: "#FFCA20",
  paper: "#F3F4EE",
  pearl: "#DBE1D8",
  stone: "#CCCCCC",
};

export const fonts = {
  regular: "DMSans-Regular",
  medium: "DMSans-Medium",
  semiBold: "DMSans-SemiBold",
  bold: "DMSans-Bold",
  extraBold: "DMSans-ExtraBold",
};

export const shadow = {
  card: Platform.select({
    web: {
      boxShadow: "0px 4px 16px rgba(2, 2, 0, 0.06)",
    },
    default: {
      shadowColor: "#15251F",
      shadowOffset: { width: 0, height: 4 },
      shadowOpacity: 0.06,
      shadowRadius: 12,
      elevation: 3,
    },
  }),
  floating: Platform.select({
    web: {
      boxShadow: "0px 8px 28px rgba(2, 2, 0, 0.12)",
    },
    default: {
      shadowColor: "#15251F",
      shadowOffset: { width: 0, height: 8 },
      shadowOpacity: 0.12,
      shadowRadius: 18,
      elevation: 8,
    },
  }),
  nav: Platform.select({
    web: {
      boxShadow: "0px -4px 20px rgba(2, 2, 0, 0.08)",
    },
    default: {
      shadowColor: "#15251F",
      shadowOffset: { width: 0, height: -4 },
      shadowOpacity: 0.08,
      shadowRadius: 14,
      elevation: 10,
    },
  }),
};

export const images = {
  garaLogo: require("../assets/gara.jpg"),
  userAvatar: require("../assets/user.png"),
  rideCar: require("../assets/rideCarSource.png"),
  car: require("../assets/rideCarSource.png"),
  taxiCar: require("../assets/rideCarSource.png"),
  van: require("../assets/van.png"),
  truck: require("../assets/truck.png"),
  bike: require("../assets/bike.png"),
  firstClassSource: require("../assets/firstClassSource.png"),
  vipExecutiveSource: require("../assets/vipExecutiveSource.png"),
  packageBanner: require("../assets/packageBanner.png"),
  rentalBanner: require("../assets/rentalBanner.png"),
  offerBg: require("../assets/offerBg.png"),
  promoCode: require("../assets/promoCode.png"),
  referral: require("../assets/referral.png"),
  noRides: require("../assets/noRides.png"),
  profileBg: require("../assets/profileBackground.png"),
  pin: require("../assets/pin.png"),
};

export const money = (n) => "₦" + Number(n || 0).toLocaleString("en-NG");
