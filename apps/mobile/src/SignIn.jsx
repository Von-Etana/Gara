import { useState } from "react";
import { Pressable, StyleSheet, View } from "react-native";
import { requestOtp, signIn, verifyOtp } from "./lib/api";
import { Btn, c, Field, Icon, s, T } from "./ui";

export default function SignIn({ done, intent = "login" }) {
  const [mode, setMode] = useState("otp"); // "otp" | "key"
  const [channel, setChannel] = useState("phone"); // "phone" | "email"
  const [identifier, setIdentifier] = useState("");
  const [code, setCode] = useState("");
  const [name, setName] = useState("");
  const [otpSent, setOtpSent] = useState(null);
  const [key, setKey] = useState("");
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);
  const [accepted, setAccepted] = useState(false);

  async function sendCode() {
    if (intent === "signup" && !name.trim()) {
      setError("Add your name so we can personalise your Gara experience.");
      return;
    }
    if (intent === "signup" && !accepted) {
      setError("Please accept the Gara terms to continue.");
      return;
    }
    setBusy(true);
    setError("");
    try {
      const res = await requestOtp(channel, identifier.trim());
      setOtpSent(res);
    } catch (e) {
      setError(e.message);
    } finally {
      setBusy(false);
    }
  }

  async function confirmOtp() {
    setBusy(true);
    setError("");
    try {
      const account = await verifyOtp(
        channel,
        identifier.trim(),
        code.trim(),
        name.trim(),
      );
      setOtpSent(null);
      setCode("");
      done(account.roles[0]);
    } catch (e) {
      setError(e.message);
    } finally {
      setBusy(false);
    }
  }

  async function connectKey() {
    setBusy(true);
    setError("");
    try {
      const account = await signIn(key.trim());
      done(account.roles[0]);
    } catch (e) {
      setError(e.message);
    } finally {
      setBusy(false);
    }
  }

  return (
    <View style={s.card}>
      {intent === "signup" && !otpSent && <View style={si.progressRow}>
        <View style={[si.progressStep, si.progressActive]}><T bold size={11}>1</T></View>
        <View style={si.progressLine} />
        <View style={si.progressStep}><T bold size={11} color={c.muted}>2</T></View>
        <T size={11} color={c.muted}>Two quick steps to get moving</T>
      </View>}
      <View style={s.between}>
        <View style={[s.row, { flex: 1 }]}>
          <View style={si.iconBox}>
            <Icon
              name={mode === "otp" ? "smartphone" : "key"}
              size={18}
              color={c.ink}
            />
          </View>
          <View style={{ flex: 1 }}>
            <T bold size={16}>
              {mode === "otp" ? intent === "signup" ? "Create your Gara account" : "Welcome back" : "Connect access key"}
            </T>
            <T size={12} color={c.muted}>
              {mode === "otp"
                ? intent === "signup" ? "A few details, then you’re ready to move." : "Sign in with a one-time code."
                : "Admin-issued operator access key"}
            </T>
          </View>
        </View>
      </View>

      {/* Mode Switch */}
      <View style={si.modeTabs}>
        {[
          ["otp", "One-time code"],
          ["key", "Access Key"],
        ].map(([mKey, label]) => {
          const active = mode === mKey;
          return (
            <Pressable
              key={mKey}
              onPress={() => {
                setMode(mKey);
                setError("");
              }}
              style={[si.modeTab, active && si.modeTabActive]}
            >
              <T semi size={12} color={active ? c.ink : c.muted}>
                {label}
              </T>
            </Pressable>
          );
        })}
      </View>

      {mode === "otp" ? (
        <>
          {intent === "signup" && !otpSent && <Field
            placeholder="Your full name"
            icon="user"
            autoCapitalize="words"
            value={name}
            onChangeText={(v) => { setName(v); setError(""); }}
          />}
          <View style={s.row}>
            {[
              ["phone", "Phone (+234)"],
              ["email", "Email"],
            ].map(([ch, label]) => {
              const active = channel === ch;
              return (
                <Pressable
                  key={ch}
                  onPress={() => {
                    setChannel(ch);
                    setOtpSent(null);
                    setError("");
                  }}
                  style={[si.chChip, active && si.chChipActive]}
                >
                  <T semi size={12} color={active ? c.primary : c.muted}>
                    {label}
                  </T>
                </Pressable>
              );
            })}
          </View>

          <Field
            placeholder={
              channel === "phone" ? "0803 000 0000" : "rider@gara.ng"
            }
            icon={channel === "phone" ? "phone" : "mail"}
            keyboardType={channel === "phone" ? "phone-pad" : "email-address"}
            autoCapitalize="none"
            value={identifier}
            onChangeText={(v) => {
              setIdentifier(v);
              setOtpSent(null);
              setCode("");
              setError("");
            }}
          />

          {otpSent ? (
            <>
              <View style={si.otpNotice}>
                <Icon name="check-circle" size={14} color={c.successDeep} />
                <T size={12} color={c.successDeep} style={{ flex: 1 }}>
                  Code sent to {otpSent.identifier}
                  {otpSent.dev_code ? ` · Dev code: ${otpSent.dev_code}` : ""}
                </T>
              </View>
              <Field
                placeholder="Enter 6-digit code"
                icon="shield"
                keyboardType="numeric"
                value={code}
                onChangeText={setCode}
              />
              {intent === "signup" && <View style={si.verifiedName}><Icon name="user" size={14} color={c.successDeep} /><T size={12} color={c.successDeep}>Signing up as {name}</T></View>}
              <Btn
                disabled={code.trim().length < 4 || busy}
                loading={busy}
                icon="check"
                onPress={confirmOtp}
              >
                Verify &amp; sign in
              </Btn>
              <Btn light small disabled={busy} onPress={() => setOtpSent(null)}>
                Change {channel}
              </Btn>
            </>
          ) : (
            <>
            {intent === "signup" && <Pressable style={si.termsRow} onPress={() => setAccepted((v) => !v)}>
              <View style={[si.checkbox, accepted && si.checkboxActive]}>{accepted && <Icon name="check" size={12} />}</View>
              <T size={11} color={c.muted} style={{ flex: 1 }}>I agree to Gara’s Terms of Service and Privacy Policy.</T>
            </Pressable>}
            <Btn
              variant="dark"
              disabled={identifier.trim().length < 4 || busy || (intent === "signup" && (!name.trim() || !accepted))}
              loading={busy}
              icon="send"
              onPress={sendCode}
            >
              Send verification code
            </Btn>
            </>
          )}
        </>
      ) : (
        <>
          <Field
            placeholder="Paste private access key"
            icon="lock"
            secureTextEntry
            autoCapitalize="none"
            value={key}
            onChangeText={(v) => {
              setKey(v);
              setError("");
            }}
          />
          <Btn
            variant="dark"
            disabled={!key.trim() || busy}
            loading={busy}
            icon="log-in"
            onPress={connectKey}
          >
            {busy ? "Connecting…" : "Connect account"}
          </Btn>
        </>
      )}

      {!!error && (
        <View style={si.errBox}>
          <Icon name="alert-circle" size={15} color={c.alert} />
          <T size={13} color={c.alert} style={{ flex: 1 }}>
            {error}
          </T>
        </View>
      )}
    </View>
  );
}

const si = StyleSheet.create({
  progressRow: { flexDirection: "row", alignItems: "center", gap: 7, marginBottom: 14 },
  progressStep: { width: 22, height: 22, borderRadius: 11, backgroundColor: c.bg, alignItems: "center", justifyContent: "center" },
  progressActive: { backgroundColor: c.primary },
  progressLine: { width: 18, height: 1, backgroundColor: c.border },
  verifiedName: { flexDirection: "row", alignItems: "center", gap: 7, backgroundColor: c.successBg, padding: 10, borderRadius: 10 },
  termsRow: { flexDirection: "row", alignItems: "center", gap: 9, marginTop: 2 },
  checkbox: { width: 20, height: 20, borderRadius: 6, borderWidth: 1, borderColor: c.border, alignItems: "center", justifyContent: "center" },
  checkboxActive: { backgroundColor: c.primary, borderColor: c.primary },
  iconBox: {
    width: 38,
    height: 38,
    borderRadius: 12,
    backgroundColor: c.primarySoft,
    alignItems: "center",
    justifyContent: "center",
  },
  modeTabs: {
    flexDirection: "row",
    backgroundColor: c.bg,
    borderRadius: 12,
    padding: 4,
    gap: 4,
  },
  modeTab: {
    flex: 1,
    paddingVertical: 8,
    borderRadius: 9,
    alignItems: "center",
  },
  modeTabActive: {
    backgroundColor: c.primary,
  },
  chChip: {
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: 16,
    backgroundColor: c.bg,
    borderWidth: 1,
    borderColor: c.border,
  },
  chChipActive: {
    backgroundColor: c.ink,
    borderColor: c.ink,
  },
  otpNotice: {
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
    backgroundColor: c.successBg,
    padding: 10,
    borderRadius: 10,
  },
  errBox: {
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
    backgroundColor: c.alertBg,
    padding: 10,
    borderRadius: 10,
  },
});
