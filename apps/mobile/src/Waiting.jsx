import { useEffect, useState } from "react";
import { StyleSheet, View } from "react-native";
import { c, money } from "./theme";
import { Icon, T } from "./ui";

export default function Waiting({ job }) {
  const [now, setNow] = useState(Date.now);
  useEffect(() => {
    const timer = setInterval(() => setNow(Date.now()), 1000);
    return () => clearInterval(timer);
  }, []);

  const start = Date.parse(job.waitStart.replace(" ", "T") + "Z");
  const seconds = Math.max(
    0,
    Math.ceil((start + job.quote.grace * 60000 - now) / 1000),
  );
  const time =
    Math.floor(seconds / 60) + ":" + String(seconds % 60).padStart(2, "0");

  const isWarning = seconds > 0 && seconds <= 60;
  const isOver = seconds === 0;

  return (
    <View
      accessibilityLiveRegion="polite"
      style={[
        w.pill,
        {
          backgroundColor: isOver
            ? c.alertBg
            : isWarning
              ? c.pendingBg
              : c.successBg,
          borderColor: isOver
            ? "#F5C2BE"
            : isWarning
              ? "#F7DC88"
              : "#B9E2D6",
        },
      ]}
    >
      <Icon
        name="clock"
        size={15}
        color={isOver ? c.alert : isWarning ? "#9C6D00" : c.successDeep}
      />
      <T
        semi
        tabular
        size={13}
        color={isOver ? c.alert : isWarning ? "#9C6D00" : c.successDeep}
        style={{ flex: 1 }}
      >
        {seconds > 60
          ? `Free waiting · ${time} remaining`
          : seconds > 0
            ? `Free waiting ends in ${time} · then ${money(job.quote.waiting)}/min`
            : job.quote.waiting
              ? `Chargeable waiting active (${money(job.quote.waiting)}/min)`
              : "Free waiting ended · no waiting fee on this tier"}
      </T>
    </View>
  );
}

const w = StyleSheet.create({
  pill: {
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
    paddingHorizontal: 12,
    paddingVertical: 9,
    borderRadius: 12,
    borderWidth: 1,
  },
});
