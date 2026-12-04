import { useState } from "react";
import {
  ActivityIndicator,
  Platform,
  Pressable,
  StyleSheet,
  Text,
  TextInput,
  View,
} from "react-native";
import Feather from "@expo/vector-icons/Feather";
import Ionicons from "@expo/vector-icons/Ionicons";
import { c, fonts, shadow } from "./theme";

export { c, fonts, shadow };

export function Icon({ name, size = 20, color = c.primaryText, pack = "feather" }) {
  if (pack === "ion") {
    return (
      <Ionicons
        accessible={false}
        aria-hidden
        name={name}
        size={size}
        color={color}
      />
    );
  }
  return (
    <Feather
      accessible={false}
      aria-hidden
      name={name}
      size={size}
      color={color}
    />
  );
}

export function T({
  children,
  size = 14,
  weight,
  bold,
  medium,
  semi,
  color = c.primaryText,
  tabular,
  style,
  ...rest
}) {
  const family =
    weight === "extra"
      ? fonts.extraBold
      : bold || weight === "bold"
        ? fonts.bold
        : semi || weight === "semi"
          ? fonts.semiBold
          : medium || weight === "medium"
            ? fonts.medium
            : fonts.regular;

  return (
    <Text
      style={[
        {
          fontSize: size,
          fontFamily: family,
          letterSpacing: size >= 22 ? -0.7 : 0,
          color,
          ...(tabular ? { fontVariant: ["tabular-nums"] } : null),
        },
        style,
      ]}
      {...rest}
    >
      {children}
    </Text>
  );
}

export function Btn({
  children,
  onPress,
  variant = "primary", // "primary" (#FFCA20), "dark" (#020200), "light" (#F4F4F4), "danger" (#E33528), "outline"
  light,
  disabled,
  loading,
  icon,
  style,
  small,
}) {
  const resolved = light ? "light" : variant;
  const bgMap = {
    primary: c.primary,
    dark: c.ink,
    light: c.bg,
    danger: c.alert,
    outline: c.white,
    success: c.teal,
  };
  const fgMap = {
    primary: c.ink,
    dark: c.white,
    light: c.primaryText,
    danger: c.white,
    outline: c.primaryText,
    success: c.white,
  };
  const bg = bgMap[resolved] || c.primary;
  const fg = fgMap[resolved] || c.ink;

  return (
    <Pressable
      accessibilityRole="button"
      disabled={disabled || loading}
      onPress={onPress}
      style={({ pressed }) => [
        s.btn,
        small && s.btnSmall,
        {
          backgroundColor: bg,
          borderWidth: resolved === "outline" ? 1 : 0,
          borderColor: c.border,
          opacity: disabled || loading ? 0.5 : pressed ? 0.85 : 1,
          transform: [{ scale: pressed ? 0.99 : 1 }],
        },
        style,
      ]}
    >
      {loading ? (
        <ActivityIndicator size="small" color={fg} />
      ) : (
        <>
          {icon && <Icon name={icon} size={small ? 15 : 18} color={fg} />}
          <T bold size={small ? 13 : 15} color={fg}>
            {children}
          </T>
        </>
      )}
    </Pressable>
  );
}

export function StatusBadge({ status }) {
  const map = {
    Requested: { label: "Pending", color: c.pending, bg: c.pendingBg },
    Accepted: { label: "Driver Assigned", color: c.active, bg: c.activeBg },
    Arrived: { label: "Arrived", color: c.tealDark, bg: c.successBg },
    "In progress": { label: "Active Trip", color: c.active, bg: c.activeBg },
    "At destination": {
      label: "At Drop-off",
      color: c.schedule,
      bg: c.scheduleBg,
    },
    Completed: { label: "Completed", color: c.successDeep, bg: c.successBg },
    Cancelled: { label: "Cancelled", color: c.alert, bg: c.alertBg },
    "Delivery failed": { label: "Failed", color: c.alert, bg: c.alertBg },
    Returned: { label: "Returned", color: c.muted, bg: c.bg },
    Approved: { label: "Approved", color: c.successDeep, bg: c.successBg },
    "Pending review": { label: "In Review", color: c.pending, bg: c.pendingBg },
  };
  const meta = map[status] || {
    label: status,
    color: c.primaryText,
    bg: c.bg,
  };
  return (
    <View style={[s.badge, { backgroundColor: meta.bg }]}>
      <View style={[s.badgeDot, { backgroundColor: meta.color }]} />
      <T semi size={12} color={meta.color}>
        {meta.label}
      </T>
    </View>
  );
}

export function Choices({ label, items, value, change }) {
  return (
    <View style={s.group}>
      {!!label && (
        <T semi size={13} color={c.muted}>
          {label}
        </T>
      )}
      <View style={s.wrap}>
        {items.map((item) => {
          const active = item === value;
          return (
            <Pressable
              key={String(item)}
              accessibilityRole="radio"
              accessibilityState={{ checked: active }}
              onPress={() => change(item)}
              style={[
                s.chip,
                active && {
                  backgroundColor: c.ink,
                  borderColor: c.ink,
                },
              ]}
            >
              <T
                semi={active}
                size={13}
                color={active ? c.primary : c.primaryText}
              >
                {item}
              </T>
            </Pressable>
          );
        })}
      </View>
    </View>
  );
}

export function Field({
  label,
  value,
  onChangeText,
  placeholder,
  icon,
  secureTextEntry,
  keyboardType,
  autoCapitalize,
  multiline,
  maxLength = 240,
}) {
  const [focused, setFocused] = useState(false);
  return (
    <View style={s.group}>
      {!!label && (
        <T semi size={13} color={c.muted}>
          {label}
        </T>
      )}
      <View style={[s.inputWrap, focused && { borderColor: c.tealDark, backgroundColor: c.white }, multiline && { minHeight: 84, alignItems: "flex-start", paddingVertical: 10 }]}>
        {icon && (
          <Icon
            name={icon}
            size={17}
            color={c.muted}
          />
        )}
        <TextInput
          accessibilityLabel={label || placeholder}
          placeholder={placeholder}
          value={value}
          maxLength={maxLength}
          secureTextEntry={secureTextEntry}
          keyboardType={keyboardType}
          autoCapitalize={autoCapitalize}
          multiline={multiline}
          onFocus={() => setFocused(true)}
          onBlur={() => setFocused(false)}
          onChangeText={onChangeText}
          placeholderTextColor={c.regularText}
          style={[s.inputField, multiline && { textAlignVertical: "top" }]}
        />
      </View>
    </View>
  );
}

export function RouteTimeline({ pickup, stop, destination, compact }) {
  return (
    <View style={s.timeline}>
      <View style={s.timelineRow}>
        <View style={s.originOuter}>
          <View style={s.originInner} />
        </View>
        <View style={{ flex: 1 }}>
          {!compact && (
            <T size={11} medium color={c.regularText}>
              PICKUP
            </T>
          )}
          <T semi size={compact ? 14 : 15} numberOfLines={1}>
            {pickup}
          </T>
        </View>
      </View>

      {!!stop && (
        <>
          <View style={s.timelineConnector} />
          <View style={s.timelineRow}>
            <View style={s.stopDot} />
            <View style={{ flex: 1 }}>
              {!compact && (
                <T size={11} medium color={c.regularText}>
                  STOP
                </T>
              )}
              <T medium size={13} color={c.muted} numberOfLines={1}>
                {stop}
              </T>
            </View>
          </View>
        </>
      )}

      <View style={s.timelineConnector} />

      <View style={s.timelineRow}>
        <View style={s.destOuter}>
          <Icon name="map-pin" size={12} color={c.white} />
        </View>
        <View style={{ flex: 1 }}>
          {!compact && (
            <T size={11} medium color={c.regularText}>
              DESTINATION
            </T>
          )}
          <T semi size={compact ? 14 : 15} numberOfLines={1}>
            {destination}
          </T>
        </View>
      </View>
    </View>
  );
}

export function BottomNav({ tabs, active, onSelect }) {
  return (
    <View style={[s.navOuter, shadow.nav]}>
      <View style={s.navInner}>
        {tabs.map((t) => {
          const isFocused = active === t.key;
          return (
            <Pressable
              key={t.key}
              accessibilityRole="tab"
              accessibilityLabel={t.label}
              accessibilityState={{ selected: isFocused }}
              onPress={() => onSelect(t.key)}
              style={[
                s.navPill,
                isFocused && s.navPillActive,
              ]}
            >
              <Icon
                name={t.icon}
                size={19}
                color={isFocused ? c.ink : c.regularText}
              />
              {isFocused && (
                <T bold size={13} color={c.ink}>
                  {t.label}
                </T>
              )}
            </Pressable>
          );
        })}
      </View>
    </View>
  );
}

export const s = StyleSheet.create({
  root: { flex: 1, backgroundColor: c.bg },
  shell: {
    flex: 1,
    width: "100%",
    maxWidth: 520,
    alignSelf: "center",
    backgroundColor: c.bg,
  },
  body: {
    padding: 16,
    gap: 14,
    paddingBottom: 28,
  },
  row: { flexDirection: "row", alignItems: "center", gap: 10 },
  between: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    gap: 10,
  },
  wrap: { flexDirection: "row", gap: 8, flexWrap: "wrap" },
  group: { gap: 8 },
  card: {
    backgroundColor: c.white,
    borderWidth: 1,
    borderColor: c.border,
    borderRadius: 20,
    padding: 18,
    gap: 12,
    ...shadow.card,
  },
  btn: {
    minHeight: 48,
    borderRadius: 12,
    paddingHorizontal: 18,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 8,
  },
  btnSmall: {
    minHeight: 44,
    borderRadius: 10,
    paddingHorizontal: 14,
  },
  chip: {
    minHeight: 44,
    paddingHorizontal: 14,
    justifyContent: "center",
    alignItems: "center",
    backgroundColor: c.bg,
    borderRadius: 20,
    borderWidth: 1,
    borderColor: c.border,
  },
  badge: {
    flexDirection: "row",
    alignItems: "center",
    gap: 6,
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 20,
  },
  badgeDot: {
    width: 6,
    height: 6,
    borderRadius: 3,
  },
  inputWrap: {
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
    backgroundColor: c.white,
    borderColor: c.border,
    borderWidth: 1.2,
    minHeight: 48,
    borderRadius: 12,
    paddingHorizontal: 14,
  },
  inputField: {
    flex: 1,
    fontFamily: fonts.regular,
    color: c.primaryText,
    fontSize: 15,
    ...(Platform.OS === "web" ? { outlineStyle: "none" } : null),
  },
  divider: { height: 1, backgroundColor: c.divider },
  dashedDivider: {
    height: 1,
    borderStyle: "dashed",
    borderBottomWidth: 1,
    borderColor: c.border,
  },
  timeline: { gap: 2 },
  timelineRow: { flexDirection: "row", alignItems: "center", gap: 12 },
  originOuter: {
    width: 22,
    height: 22,
    borderRadius: 11,
    backgroundColor: c.primarySoft,
    alignItems: "center",
    justifyContent: "center",
    borderWidth: 1,
    borderColor: c.primary,
  },
  originInner: {
    width: 8,
    height: 8,
    borderRadius: 4,
    backgroundColor: c.primaryDeep,
  },
  stopDot: {
    width: 14,
    height: 14,
    marginHorizontal: 4,
    borderRadius: 7,
    backgroundColor: c.activeBg,
    borderWidth: 2,
    borderColor: c.active,
  },
  destOuter: {
    width: 22,
    height: 22,
    borderRadius: 11,
    backgroundColor: c.ink,
    alignItems: "center",
    justifyContent: "center",
  },
  timelineConnector: {
    width: 2,
    height: 14,
    marginLeft: 10,
    borderLeftWidth: 1.5,
    borderStyle: "dashed",
    borderColor: c.primary,
  },
  navOuter: {
    backgroundColor: c.white,
    borderTopWidth: 1,
    borderColor: c.border,
    borderTopLeftRadius: 22,
    borderTopRightRadius: 22,
    paddingHorizontal: 14,
    paddingVertical: 10,
  },
  navInner: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
  },
  navPill: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 7,
    height: 44,
    paddingHorizontal: 16,
    borderRadius: 22,
  },
  navPillActive: {
    backgroundColor: c.primary,
  },
});
