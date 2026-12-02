import { Platform } from "react-native";

export const c = {
  // Brand & Surfaces (GoCab Signature + Gara Executive Polish)
  primary: "#FFCA20",
  primaryDeep: "#E5B20B",
  primarySoft: "#FFF7E5",
  ink: "#020200",
  primaryText: "#1F1F1F",
  charcoal: "#2A2A2A",
  slate: "#454545",
  muted: "#777777",
  regularText: "#8F8F8F",
  subtitle: "#9BA6B8",
  bg: "#F4F4F4",
  bottomSheet: "#F7F7F9",
  white: "#FFFFFF",
  border: "#E9E9E9",
  divider: "#EEEEEE",
  go: "#CCCCCC",

  // Semantic Status Tokens
  success: "#20B149",
  successDeep: "#065C46",
  successBg: "#E8F4F1",
  active: "#3F8FDA",
  activeBg: "#ECF4FB",
  pending: "#FFB400",
  pendingBg: "#FFF7E5",
  schedule: "#7F00FF",
  scheduleBg: "#F2E5FF",
  alert: "#E33528",
  alertBg: "#FEEBEB",
  teal: "#32A284",
  tealDark: "#005841",

  // Aliases for legacy compatibility
  gold: "#FFCA20",
  paper: "#F4F4F4",
  pearl: "#E9E9E9",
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
      shadowColor: "#020200",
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
      shadowColor: "#020200",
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
      shadowColor: "#020200",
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
  rideCar: require("../assets/car.png"),
  car: require("../assets/car.png"),
  taxiCar: require("../assets/TaxiCar.png"),
  van: require("../assets/van.png"),
  truck: require("../assets/truck.png"),
  bike: require("../assets/bike.png"),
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
