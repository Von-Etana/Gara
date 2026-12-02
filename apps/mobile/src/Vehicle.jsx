import { useState } from "react";
import { Platform, Pressable, StyleSheet, View } from "react-native";
import * as DocumentPicker from "expo-document-picker";
import { upload } from "./lib/api";
import { Btn, c, Field, Icon, s, T } from "./ui";

export default function Vehicle({ done }) {
  const [values, setValues] = useState({
    make: "",
    model: "",
    year: "",
    registration: "",
    seats: "4",
    bags: "2",
    condition: "",
  });
  const [files, setFiles] = useState({});
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);

  async function pick(key) {
    try {
      const r = await DocumentPicker.getDocumentAsync({
        type:
          key === "photo"
            ? ["image/jpeg", "image/png"]
            : ["image/jpeg", "image/png", "application/pdf"],
      });
      if (!r.canceled) setFiles({ ...files, [key]: r.assets[0] });
    } catch (e) {
      setError(e.message);
    }
  }

  async function submit() {
    setBusy(true);
    setError("");
    try {
      const form = new FormData();
      for (const [k, v] of Object.entries(values)) form.append(k, v);
      for (const [k, a] of Object.entries(files)) {
        form.append(
          k,
          Platform.OS === "web"
            ? a.file
            : { uri: a.uri, name: a.name, type: a.mimeType },
        );
      }
      await upload("/vehicles", "Mobility Partner", form);
      done();
    } catch (e) {
      setError(e.message);
    } finally {
      setBusy(false);
    }
  }

  const docLabels = [
    ["photo", "Vehicle photograph", "camera", "JPG or PNG · max 5 MB"],
    ["registration_file", "Registration document", "file-text", "JPG, PNG or PDF"],
    ["insurance", "Insurance certificate", "shield", "JPG, PNG or PDF"],
  ];

  return (
    <View style={s.group}>
      <View style={s.between}>
        <Pressable onPress={done} style={v.backBtn} accessibilityRole="button">
          <Icon name="arrow-left" size={18} color={c.ink} />
        </Pressable>
        <View style={{ flex: 1 }}>
          <T bold size={20}>
            Register vehicle
          </T>
          <T size={12} color={c.muted}>
            Submit vehicle specs & compliance documents
          </T>
        </View>
      </View>

      <View style={s.card}>
        <T bold size={15}>
          Vehicle specifications
        </T>
        <View style={v.grid2}>
          <View style={{ flex: 1 }}>
            <Field
              label="Make"
              placeholder="e.g. Toyota"
              value={values.make}
              onChangeText={(val) => setValues({ ...values, make: val })}
            />
          </View>
          <View style={{ flex: 1 }}>
            <Field
              label="Model"
              placeholder="e.g. Camry"
              value={values.model}
              onChangeText={(val) => setValues({ ...values, model: val })}
            />
          </View>
        </View>

        <View style={v.grid2}>
          <View style={{ flex: 1 }}>
            <Field
              label="Model year"
              placeholder="2023"
              keyboardType="numeric"
              value={values.year}
              onChangeText={(val) => setValues({ ...values, year: val })}
            />
          </View>
          <View style={{ flex: 1 }}>
            <Field
              label="Plate / Reg no."
              placeholder="LSD-492-KY"
              value={values.registration}
              onChangeText={(val) =>
                setValues({ ...values, registration: val })
              }
            />
          </View>
        </View>

        <View style={v.grid2}>
          <View style={{ flex: 1 }}>
            <Field
              label="Passenger seats"
              keyboardType="numeric"
              value={values.seats}
              onChangeText={(val) => setValues({ ...values, seats: val })}
            />
          </View>
          <View style={{ flex: 1 }}>
            <Field
              label="Luggage (bags)"
              keyboardType="numeric"
              value={values.bags}
              onChangeText={(val) => setValues({ ...values, bags: val })}
            />
          </View>
        </View>

        <Field
          label="Vehicle & interior condition"
          placeholder="Clean cabin, working A/C, no body damage"
          value={values.condition}
          onChangeText={(val) => setValues({ ...values, condition: val })}
        />
      </View>

      <View style={s.card}>
        <T bold size={15}>
          Compliance documents
        </T>
        {docLabels.map(([k, label, icon, hint]) => {
          const file = files[k];
          return (
            <Pressable
              key={k}
              onPress={() => pick(k)}
              style={[v.uploadTile, file && v.uploadTileDone]}
              accessibilityRole="button"
            >
              <View style={[v.uploadIcon, file && { backgroundColor: c.successBg }]}>
                <Icon
                  name={file ? "check" : icon}
                  size={18}
                  color={file ? c.successDeep : c.ink}
                />
              </View>
              <View style={{ flex: 1 }}>
                <T semi size={14} numberOfLines={1}>
                  {file ? file.name : label}
                </T>
                <T size={12} color={file ? c.successDeep : c.muted}>
                  {file ? "Attached · Tap to replace" : hint}
                </T>
              </View>
              <Icon name="upload-cloud" size={18} color={c.muted} />
            </Pressable>
          );
        })}
        <T size={12} color={c.muted}>
          Use sample documents in the local preview. Maximum 5 MB per file.
        </T>
      </View>

      {!!error && (
        <View style={v.errBox}>
          <Icon name="alert-circle" size={16} color={c.alert} />
          <T size={13} color={c.alert} style={{ flex: 1 }}>
            {error}
          </T>
        </View>
      )}

      <Btn onPress={submit} loading={busy} disabled={busy} icon="check-circle">
        Submit for review
      </Btn>
      <Btn light onPress={done} disabled={busy}>
        Cancel
      </Btn>
    </View>
  );
}

const v = StyleSheet.create({
  backBtn: {
    width: 40,
    height: 40,
    borderRadius: 12,
    backgroundColor: c.white,
    borderWidth: 1,
    borderColor: c.border,
    alignItems: "center",
    justifyContent: "center",
  },
  grid2: {
    flexDirection: "row",
    gap: 10,
  },
  uploadTile: {
    flexDirection: "row",
    alignItems: "center",
    gap: 12,
    padding: 12,
    borderRadius: 12,
    borderWidth: 1,
    borderStyle: "dashed",
    borderColor: c.go,
    backgroundColor: c.bottomSheet,
  },
  uploadTileDone: {
    borderStyle: "solid",
    borderColor: "#A6DCCB",
    backgroundColor: "#F5FBF9",
  },
  uploadIcon: {
    width: 38,
    height: 38,
    borderRadius: 10,
    backgroundColor: c.white,
    alignItems: "center",
    justifyContent: "center",
  },
  errBox: {
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
    backgroundColor: c.alertBg,
    padding: 12,
    borderRadius: 12,
  },
});
