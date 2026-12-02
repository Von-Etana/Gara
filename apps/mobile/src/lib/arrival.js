import * as Location from "expo-location";
export async function arrivalPosition() {
  const permission = await Location.requestForegroundPermissionsAsync();
  if (!permission.granted)
    throw new Error("Allow location access to verify arrival at pickup.");
  const { coords } = await Location.getCurrentPositionAsync({
    accuracy: Location.Accuracy.High,
  });
  return {
    lat: coords.latitude,
    lon: coords.longitude,
    accuracy: coords.accuracy,
  };
}
