import Welcome, { ScreenEntrance } from "../Welcome";
import { useCallback, useEffect, useRef, useState } from "react";
import {
  ActivityIndicator,
  Modal,
  Pressable,
  RefreshControl,
  ScrollView,
  StyleSheet,
  View,
} from "react-native";
import { SafeAreaView } from "react-native-safe-area-context";
import { StatusBar } from "expo-status-bar";
import Constants from "expo-constants";
import { api, hasSavedSession, listOrders } from "../lib/api";
import { arrivalPosition } from "../lib/arrival";
import Booking from "../Booking";
import {
  AccountTab,
  ActivityTab,
  CustomerHome,
  ServicesTab,
} from "../CustomerViews";
import {
  PartnerEarningsTab,
  PartnerFleetTab,
  PartnerHome,
  PartnerJobsTab,
} from "../PartnerViews";
import SignIn from "../SignIn";
import Vehicle from "../Vehicle";
import { BottomNav, Btn, c, Icon, s, T } from "../ui";


const isPartnerRole = (r) => ["Pilot", "Mobility Partner"].includes(r);

function orderToJob(order) {
  const stops = order.stops || [];
  const pickup = stops.find((s) => s.stop_type === "pickup") || stops[0];
  const destination = stops.find((s) => s.stop_type === "destination") || stops.at(-1);
  const middle = stops.find((s) => s.stop_type === "stop");
  const charge = order.charge_snapshot || {};
  const delivery = order.order_type === "delivery";
  return {
    id: order.id,
    status: order.status,
    details: {
      category: order.category,
      pickup: pickup?.address || "Pickup",
      destination: destination?.address || "Destination",
      stop: middle?.address,
      handling: delivery ? "Handy" : "Car",
      passengers: 1,
      bags: 0,
      schedule: order.schedule_minutes || 0,
      notes: order.notes,
    },
    quote: {
      fare: charge.total_charge || 0,
      earnings: charge.partner_credit || 0,
      commission: charge.platform_commission || 0,
      distance: 0,
      waiting: 0,
    },
    waitCredit: 0,
    waitFee: charge.waiting_fee || 0,
    waitingStages: [],
  };
}

export default function Home() {
  const configuredRole = Constants.expoConfig?.extra?.garaRole;
  const configuredName = Constants.expoConfig?.name || "";
  const localMobilityPreview = typeof globalThis.location !== "undefined" && globalThis.location.port === "8082";
  const appRole = localMobilityPreview
    ? "Mobility Partner"
    : configuredRole && configuredRole !== "Customer"
    ? configuredRole
    : configuredName.includes("Mobility Partner")
      ? "Mobility Partner"
      : configuredName.includes("Pilot")
        ? "Pilot"
        : configuredName.includes("Service Partner")
          ? "Service Partner"
          : "Customer";
  const [onboardingReady, setOnboardingReady] = useState(false);
  const [authReady, setAuthReady] = useState(false);
  const [authChecked, setAuthChecked] = useState(false);
  const [authIntent, setAuthIntent] = useState("login");
  const handleOnboardingReady = useCallback(() => setOnboardingReady(true), []);
  const [partnerRole, setPartnerRole] = useState(appRole);
  const [roleModal, setRoleModal] = useState(false);
  const role = isPartnerRole(partnerRole) ? partnerRole : appRole;
  const [tab, setTab] = useState("Home");
  const [bookingOpts, setBookingOpts] = useState(null);
  const [vehicleForm, setVehicleForm] = useState(false);
  const [selectedPickup, setSelectedPickup] = useState("Lekki Phase 1");

  const [data, setData] = useState(null);
  const [error, setError] = useState("");
  const [loading, setLoading] = useState(false);
  const [pending, setPending] = useState(false);
  const generation = useRef(0);

  useEffect(() => {
    let active = true;
    hasSavedSession().then(saved => {
      if (active) { setAuthReady(saved); setAuthChecked(true); }
    }).catch(() => { if (active) setAuthChecked(true); });
    return () => { active = false; };
  }, []);

  const load = useCallback(async () => {
    const id = ++generation.current;
    setLoading(true);
    try {
      const identity = await api("/me", role);
      if (!identity.roles.includes(role)) {
        if (id === generation.current) setError(`This account does not have ${role} access. Connect an approved account to continue.`);
        return;
      }
      const result = await api("/workspace", role);
      let jobs = result.jobs || [];
      try {
        const v1 = await listOrders(role);
        if (Array.isArray(v1.data) && v1.data.length) jobs = v1.data.map(orderToJob);
      } catch {
        // Preview sessions may not have a v1 bearer token yet.
      }
      if (id === generation.current) {
        setData({ ...result, jobs });
        setError("");
        if (result.places?.length && !result.places.includes(selectedPickup)) {
          setSelectedPickup(result.places[0]);
        }
      }
    } catch (e) {
      if (id === generation.current) setError(e.message);
    } finally {
      if (id === generation.current) setLoading(false);
    }
  }, [role, selectedPickup]);

  useEffect(() => {
    if (!authReady) return;
    const initial = setTimeout(load, 0);
    const timer = setInterval(load, 20000);
    return () => {
      clearTimeout(initial);
      clearInterval(timer);
    };
  }, [authReady, load]);

  const jobs = data?.jobs || [];
  const isPartner = isPartnerRole(role);
  const isServicePartner = role === "Service Partner";
  const completed = jobs.filter((j) => j.status === "Completed");
  const active = jobs.filter(
    (j) => !["Completed", "Cancelled", "Returned"].includes(j.status),
  );

  function navigate(t) {
    setTab(t);
    setBookingOpts(null);
    setVehicleForm(false);
  }


  async function act(job, action, note) {
    setPending(true);
    try {
      const position =
        ["Arrived", "At destination"].includes(action) && !data?.preview
          ? await arrivalPosition()
          : {};
      if (action === "Support") {
        await api("/jobs/" + job.id + "/support", role, { message: note });
      } else {
        try {
          await api(`/v1/orders/${job.id}/transitions`, role, {
            action,
            note,
            ...position,
          });
        } catch (v1Error) {
          if (![401, 404, 422].includes(v1Error.status)) throw v1Error;
          await api("/jobs/" + job.id, role, { action, note, ...position });
        }
      }
      await load();
      return true;
    } catch (e) {
      setError(e.message);
      return false;
    } finally {
      setPending(false);
    }
  }

  const tabs = isPartner
    ? [
        { key: "Home", label: "Home", icon: "home" },
        { key: "Activity", label: "Rides", icon: "list" },
        {
          key: "Fleet",
          label: role === "Pilot" ? "Guide" : "Fleet",
          icon: role === "Pilot" ? "package" : "truck",
        },
        { key: "Account", label: "Earnings", icon: "credit-card" },
      ]
    : isServicePartner ? [
        { key: "Home", label: "Home", icon: "home" },
        { key: "Services", label: "Bookings", icon: "grid" },
        { key: "Activity", label: "Clients", icon: "list" },
        { key: "Account", label: "Commission", icon: "credit-card" },
      ] : [
        { key: "Home", label: "Home", icon: "home" },
        { key: "Services", label: "Category", icon: "grid" },
        { key: "Activity", label: "My Rides", icon: "clock" },
        { key: "Account", label: "Profile", icon: "user" },
      ];

  const showNav = !bookingOpts && !vehicleForm;

  if (!onboardingReady) {
    return (
      <SafeAreaView style={s.root}>
        <StatusBar style="light" />
        <View style={s.shell}>
          <Welcome role={appRole} onReady={handleOnboardingReady} />
        </View>
      </SafeAreaView>
    );
  }

  if (!authChecked || !authReady) {
    return <SafeAreaView style={s.root}>
      <StatusBar style="dark" />
      <View style={[s.shell, { justifyContent: "center", padding: 20, gap: 18 }]}>
        <T bold size={30}>Welcome to Gara</T>
        <T size={14} color={c.muted}>Sign in or create an account to continue to your {role} workspace.</T>
        <View style={s.row}>
          <Btn style={{ flex: 1 }} variant={authIntent === "login" ? "primary" : "light"} onPress={() => setAuthIntent("login")}>Log in</Btn>
          <Btn style={{ flex: 1 }} variant={authIntent === "signup" ? "primary" : "light"} onPress={() => setAuthIntent("signup")}>Sign up</Btn>
        </View>
        <SignIn key={authIntent} intent={authIntent} done={() => setAuthReady(true)} />
      </View>
    </SafeAreaView>;
  }

  return (
    <SafeAreaView style={s.root}>
      <StatusBar style="dark" />
      <View style={s.shell}>
        <ScrollView
          key={role + tab + (bookingOpts ? "b" : "") + (vehicleForm ? "v" : "")}
          keyboardShouldPersistTaps="handled"
          refreshControl={
            <RefreshControl
              refreshing={loading && !data}
              onRefresh={load}
              tintColor={c.primaryDeep}
            />
          }
          contentContainerStyle={s.body}
        >
          <ScreenEntrance>
          {!!error && tab === "Home" && (
            <View style={idx.errCard}>
              <View style={s.row}>
                <Icon name="alert-triangle" size={18} color={c.alert} />
                <T bold size={15} color={c.alert}>
                  Workspace needs attention
                </T>
              </View>
              <T size={13} color={c.primaryText}>
                {error}
              </T>
              <Btn light small onPress={load} icon="refresh-cw">
                Retry connection
              </Btn>
              <SignIn
                done={() => {
                  load();
                }}
              />
            </View>
          )}

          {loading && !data && (
            <View style={idx.loaderBox}>
              <ActivityIndicator size="large" color={c.primaryDeep} />
              <T medium size={13} color={c.muted}>
                Loading {role} workspace…
              </T>
            </View>
          )}

          {vehicleForm ? (
            <Vehicle
              done={() => {
                navigate("Fleet");
                load();
              }}
            />
          ) : bookingOpts ? (
            <Booking
              kind={bookingOpts.kind}
              role={role}
              places={data?.places || ["Lekki Phase 1", "Victoria Island", "Ikoyi", "Oniru"]}
              initialCategory={bookingOpts.category}
              initialPickup={bookingOpts.pickup || selectedPickup}
              initialDestination={bookingOpts.destination}
              initialSchedule={bookingOpts.schedule || 0}
              close={() => setBookingOpts(null)}
              done={() => {
                navigate("Activity");
                load();
              }}
            />
          ) : isPartner ? (
            tab === "Home" ? (
              <PartnerHome
                role={role}
                data={data}
                activeJobs={active}
                completedCount={completed.length}
                onOpenRoleModal={() => setRoleModal(true)}
                act={act}
                pending={pending}
              />
            ) : tab === "Activity" ? (
              <PartnerJobsTab
                jobs={jobs}
                role={role}
                act={act}
                pending={pending}
              />
            ) : tab === "Fleet" ? (
              <PartnerFleetTab
                role={role}
                vehicles={data?.vehicles || []}
                onOpenVehicleForm={() => setVehicleForm(true)}
              />
            ) : (
              <PartnerEarningsTab
                role={role}
                data={data}
                completedCount={completed.length}
                onOpenRoleModal={() => setRoleModal(true)}
                onAccountConnected={() => {
                  load();
                }}
              />
            )
          ) : tab === "Home" ? (
            <CustomerHome
              role={role}
              data={data}
              activeJobs={active}
              places={data?.places || ["Lekki Phase 1", "Victoria Island", "Ikoyi", "Oniru"]}
              selectedPickup={selectedPickup}
              onSelectPickup={setSelectedPickup}
              onStartBooking={(opts) => setBookingOpts(opts)}
              onOpenActivity={() => navigate("Activity")}
              onOpenRoleModal={() => setRoleModal(true)}
              act={act}
              pending={pending}
            />
          ) : tab === "Services" ? (
            <ServicesTab
              data={data}
              selectedPickup={selectedPickup}
              onStartBooking={(opts) => setBookingOpts(opts)}
            />
          ) : tab === "Activity" ? (
            <ActivityTab
              jobs={jobs}
              role={role}
              act={act}
              pending={pending}
            />
          ) : (
            <AccountTab
              role={role}
              data={data}
              completedCount={completed.length}
              onOpenRoleModal={null}
              onAccountConnected={() => {
                load();
              }}
            />
          )}
        </ScreenEntrance>
        </ScrollView>

        {showNav && (
          <BottomNav tabs={tabs} active={tab} onSelect={navigate} />
        )}
        {isPartnerRole(role) && <Modal visible={roleModal} transparent animationType="slide" onRequestClose={() => setRoleModal(false)}>
          <View style={idx.modalBackdrop}>
            <View style={idx.modalSheet}>
              <View style={idx.handle} />
              <T bold size={20}>Switch partner workspace</T>
              <T size={13} color={c.muted}>Use one account for passenger rides and package delivery.</T>
              {["Mobility Partner", "Pilot"].map((option) => <Pressable key={option} onPress={() => { setPartnerRole(option); setRoleModal(false); setTab("Home"); }} style={[idx.roleRow, role === option && idx.roleRowActive]}>
                <View style={idx.roleIcon}><Icon name={option === "Pilot" ? "package" : "car"} size={18} color={c.ink} /></View>
                <View style={{ flex: 1 }}><T bold size={15}>{option}</T><T size={12} color={c.muted}>{option === "Pilot" ? "Accept, verify and deliver packages" : "Accept rides and complete passenger trips"}</T></View>
                {role === option && <Icon name="check-circle" size={18} color={c.successDeep} />}
              </Pressable>)}
              <Btn light onPress={() => setRoleModal(false)}>Close</Btn>
            </View>
          </View>
        </Modal>}
      </View>

    </SafeAreaView>
  );
}

const idx = StyleSheet.create({
  errCard: {
    backgroundColor: c.alertBg,
    borderWidth: 1,
    borderColor: "#F5C2BE",
    borderRadius: 16,
    padding: 14,
    gap: 10,
  },
  loaderBox: {
    paddingVertical: 40,
    alignItems: "center",
    gap: 10,
  },
  modalBackdrop: {
    flex: 1,
    backgroundColor: "rgba(2, 2, 0, 0.5)",
    justifyContent: "flex-end",
  },
  modalSheet: {
    width: "100%",
    maxWidth: 520,
    alignSelf: "center",
    backgroundColor: c.white,
    borderTopLeftRadius: 26,
    borderTopRightRadius: 26,
    padding: 20,
    paddingBottom: 28,
    gap: 16,
  },
  handle: {
    alignSelf: "center",
    width: 44,
    height: 4,
    borderRadius: 2,
    backgroundColor: c.primary,
  },
  closeBtn: {
    width: 34,
    height: 34,
    borderRadius: 17,
    backgroundColor: c.bg,
    alignItems: "center",
    justifyContent: "center",
  },
  roleRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 12,
    padding: 12,
    borderRadius: 14,
    borderWidth: 1.5,
    borderColor: c.border,
    backgroundColor: c.white,
  },
  roleRowActive: {
    borderColor: c.primary,
    backgroundColor: c.primarySoft,
  },
  roleIcon: {
    width: 40,
    height: 40,
    borderRadius: 12,
    backgroundColor: c.bg,
    alignItems: "center",
    justifyContent: "center",
  },
});
