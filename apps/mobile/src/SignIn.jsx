import { useState } from "react";
import { Pressable, StyleSheet, View } from "react-native";
import { requestOtp, signIn, verifyOtp } from "./lib/api";
import { Btn, c, Field, Icon, s, T } from "./ui";

export default function SignIn({ done }) {
  const [mode, setMode] = useState("otp"); // "otp" | "key"
  const [channel, setChannel] = useState("phone"); // "phone" | "email"
  const [identifier, setIdentifier] = useState("");
  const [code, setCode] = useState("");
  const [name, setName] = useState("");
  const [otpSent, setOtpSent] = useState(null);
  const [key, setKey] = useState("");
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);

  async function sendCode() {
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
              {mode === "otp" ? "Sign in with OTP" : "Connect access key"}
            </T>
            <T size={12} color={c.muted}>
              {mode === "otp"
                ? "Phone or email verification with session tokens"
                : "Admin-issued operator access key"}
            </T>
          </View>
        </View>
      </View>

      {/* Mode Switch */}
      <View style={si.modeTabs}>
        {[
          ["otp", "OTP Sign-in"],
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
              <Field
                placeholder="Your name (optional for new account)"
                icon="user"
                value={name}
                onChangeText={setName}
              />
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
            <Btn
              variant="dark"
              disabled={identifier.trim().length < 4 || busy}
              loading={busy}
              icon="send"
              onPress={sendCode}
            >
              Send verification code
            </Btn>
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
