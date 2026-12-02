import { useEffect, useState } from "react";
import { Image, ImageBackground, Pressable, ScrollView, StyleSheet, View } from "react-native";
import { getPilotManifest, updatePresence } from "./lib/api";
import JobCard from "./JobCard";
import SignIn from "./SignIn";
import { images, money, shadow } from "./theme";
import { Btn, c, Icon, s, StatusBadge, T } from "./ui";

export function PartnerHome({
  role,
  data,
  activeJobs,
  completedCount,
  onOpenRoleModal,
  act,
  pending,
}) {
  const [online, setOnline] = useState(true);
  const net = data?.earnings?.net || 0;
  const commission = data?.earnings?.commission || 0;
  const openRequests = activeJobs.filter((j) => j.status === "Requested");
  const inProgress = activeJobs.filter((j) => j.status !== "Requested");

  const kpis = [
    {
      label: "Total Earnings",
      value: money(net),
      icon: "credit-card",
      accent: c.successDeep,
    },
    {
      label: "Open Requests",
      value: String(openRequests.length),
      icon: "bell",
      accent: c.primaryDeep,
    },
    {
      label: "Completed Jobs",
      value: String(completedCount),
      icon: "check-circle",
      accent: c.active,
    },
    {
      label: "Platform Fee",
      value: money(commission),
      icon: "pie-chart",
      accent: c.muted,
    },
  ];

  return (
    <View style={s.group}>
      {/* GoCab Driver Signature Yellow Header Block */}
      <View style={[pv.driverHeader, shadow.card]}>
        <View style={s.between}>
          <View style={s.row}>
            <Image source={images.garaLogo} style={pv.logo} />
            <View>
              <T bold size={17} color={c.ink}>
                {role}
              </T>
              <T size={12} color={c.charcoal}>
                {data?.name || "Partner console"} · Nationwide Nigeria
              </T>
            </View>
          </View>
          <Pressable
            onPress={onOpenRoleModal}
            style={pv.roleBtn}
            accessibilityRole="button"
          >
            <Icon name="repeat" size={15} color={c.white} />
            <T bold size={12} color={c.white}>
              Role
            </T>
          </Pressable>
        </View>

        {/* GoCab "Available for Ride (Online)" Switch Bar */}
        <Pressable
          onPress={() => {
            const next = !online;
            setOnline(next);
            updatePresence(role, next).catch(() => {});
          }}
          style={pv.statusBar}
          accessibilityRole="switch"
          accessibilityState={{ checked: online }}
        >
          <View style={s.row}>
            <View
              style={[
                pv.statusDot,
                { backgroundColor: online ? c.success : c.alert },
              ]}
            />
            <T semi size={14} color={c.ink}>
              {role === "Pilot" ? "Available for delivery" : "Available for ride"}{" "}
              <T bold color={online ? c.successDeep : c.alert}>
                ({online ? "Online" : "Offline"})
              </T>
            </T>
          </View>
          <View style={[pv.toggleTrack, online && { backgroundColor: c.ink }]}>
            <View
              style={[
                pv.toggleThumb,
                online && { transform: [{ translateX: 18 }], backgroundColor: c.primary },
              ]}
            />
          </View>
        </Pressable>
      </View>

      {/* GoCab Driver 2x2 KPI Cards with Signature Yellow Bottom Border */}
      <View style={pv.kpiGrid}>
        {kpis.map((item) => (
          <View key={item.label} style={[pv.kpiCard, shadow.card]}>
            <View style={s.between}>
              <T weight="extra" tabular size={20} color={c.ink}>
                {item.value}
              </T>
              <View style={pv.kpiIconBox}>
                <Icon name={item.icon} size={16} color={item.accent} />
              </View>
            </View>
            <T medium size={12} color={c.muted}>
              {item.label}
            </T>
            <View style={pv.kpiAccentBar} />
          </View>
        ))}
      </View>

      {/* Active / Assigned Jobs */}
      {inProgress.length > 0 && (
        <View style={s.group}>
          <T bold size={18}>
            Active assignment
          </T>
          {inProgress.map((j) => (
            <JobCard
              key={j.id}
              role={role}
              job={j}
              act={act}
              pending={pending}
            />
          ))}
        </View>
      )}

      {/* Incoming Dispatch Requests */}
      <View style={s.between}>
        <T bold size={18}>
          {role === "Pilot" ? "Delivery requests" : "Ride requests"}
        </T>
        <T size={12} color={c.muted}>
          Review route & net payout
        </T>
      </View>

      {online && openRequests.length > 0 ? (
        openRequests.map((j) => (
          <JobCard
            key={j.id}
            role={role}
            job={j}
            act={act}
            pending={pending}
          />
        ))
      ) : (
        <View style={[s.card, { alignItems: "center", paddingVertical: 28 }]}>
          <Image source={images.noRides} style={pv.emptyImg} />
          <T bold size={16}>
            {online ? "No open requests right now" : "You are currently offline"}
          </T>
          <T size={13} color={c.muted} style={{ textAlign: "center" }}>
            {online
              ? "New dispatch requests appear automatically as customers book."
              : "Switch your availability toggle to Online to receive dispatch requests."}
          </T>
        </View>
      )}
    </View>
  );
}

export function PartnerJobsTab({ jobs, role, act, pending }) {
  const [filter, setFilter] = useState("All");
  const filters = ["All", "Active", "Completed", "Failed/Returned"];

  const filtered = jobs.filter((j) => {
    if (filter === "Active") {
      return !["Completed", "Cancelled", "Returned"].includes(j.status);
    }
    if (filter === "Completed") return j.status === "Completed";
    if (filter === "Failed/Returned") {
      return ["Delivery failed", "Returned", "Cancelled"].includes(j.status);
    }
    return true;
  });

  return (
    <View style={s.group}>
      <View>
        <T bold size={24}>
          {role === "Pilot" ? "Delivery History" : "Ride History"}
        </T>
        <T size={13} color={c.muted}>
          {jobs.length} total dispatch job{jobs.length === 1 ? "" : "s"}
        </T>
      </View>

      <ScrollView
        horizontal
        showsHorizontalScrollIndicator={false}
        contentContainerStyle={{ gap: 8 }}
      >
        {filters.map((f) => {
          const active = filter === f;
          return (
            <Pressable
              key={f}
              onPress={() => setFilter(f)}
              style={[pv.filterPill, active && pv.filterPillActive]}
            >
              <T semi={active} size={13} color={active ? c.ink : c.muted}>
                {f}
              </T>
            </Pressable>
          );
        })}
      </ScrollView>

      {filtered.length > 0 ? (
        filtered.map((j) => (
          <JobCard
            key={j.id}
            role={role}
            job={j}
            act={act}
            pending={pending}
          />
        ))
      ) : (
        <View style={[s.card, { alignItems: "center", paddingVertical: 30 }]}>
          <Image source={images.noRides} style={pv.emptyImg} />
          <T bold size={16}>
            No jobs in this filter
          </T>
        </View>
      )}
    </View>
  );
}

export function PartnerFleetTab({ role, vehicles, onOpenVehicleForm }) {
  const [manifest, setManifest] = useState(null);

  useEffect(() => {
    if (role !== "Pilot") return;
    getPilotManifest(role).then(setManifest).catch(() => {});
  }, [role]);

  if (role === "Pilot") {
    return (
      <View style={s.group}>
        <T bold size={24}>
          Pilot Delivery Manifest
        </T>
        <View style={s.card}>
          <View style={s.between}>
            <T bold size={16}>
              Active Priority Queue
            </T>
            <T size={12} color={c.muted}>
              {manifest?.items?.length || 0} stops
            </T>
          </View>
          {manifest?.batch && (
            <View style={pv.manifestBanner}>
              <T semi size={12} color={c.ink}>
                Flexi Batch {manifest.batch.batch_code} · {manifest.batch.package_count}/
                {manifest.max_flexi_packages || 10} pkgs · {manifest.batch.total_weight_kg} kg
              </T>
            </View>
          )}
          {manifest?.items?.length > 0 ? (
            manifest.items.map((item, idx) => {
              const pickupStop = item.stops?.find((st) => st.stop_type === "pickup")?.address;
              const dropStop = item.stops?.find((st) => st.stop_type === "destination")?.address;
              return (
                <View key={item.order_id || idx} style={pv.manifestRow}>
                  <View style={s.between}>
                    <View style={s.row}>
                      {item.category === "Swift" && (
                        <View style={pv.swiftPill}>
                          <T bold size={10} color={c.ink}>
                            SWIFT
                          </T>
                        </View>
                      )}
                      <T bold size={13}>
                        {item.tracking_code || item.order_code}
                      </T>
                    </View>
                    <T size={12} color={c.muted}>
                      {item.batch_sequence ? `Stop #${item.batch_sequence}` : item.order_status}
                    </T>
                  </View>
                  <T size={12} color={c.muted}>
                    {pickupStop || "Pickup"} → {dropStop || "Dropoff"}
                  </T>
                </View>
              );
            })
          ) : (
            <T size={13} color={c.muted}>
              Accept a delivery job to populate your live manifest and Flexi batch sequence.
            </T>
          )}
        </View>

        <T bold size={20}>
          Courier Standards
        </T>
        <View style={s.card}>
          <View style={s.row}>
            <View style={pv.guideIcon}>
              <Icon name="package" size={20} color={c.ink} />
            </View>
            <View style={{ flex: 1 }}>
              <T bold size={16}>
                Proof of Handover Required
              </T>
              <T size={13} color={c.muted}>
                Always record recipient details or gate drop-off evidence before
                completing or flagging failed deliveries.
              </T>
            </View>
          </View>
          <View style={s.divider} />
          <T semi size={13}>
            • Swift jobs appear at the top of your dispatch queue.
          </T>
          <T semi size={13}>
            • Confirm arrival at the pickup point to start the free waiting clock.
          </T>
          <T semi size={13}>
            • Failed deliveries can be marked and returned with incident notes.
          </T>
        </View>
      </View>
    );
  }

  return (
    <View style={s.group}>
      <View style={s.between}>
        <View>
          <T bold size={24}>
            My Vehicles
          </T>
          <T size={13} color={c.muted}>
            Approved fleet vehicles qualify for dispatch tiers
          </T>
        </View>
      </View>

      {vehicles?.length > 0 ? (
        vehicles.map((v, i) => (
          <View key={i} style={s.card}>
            <View style={s.between}>
              <View style={s.row}>
                <View style={pv.vehThumb}>
                  <Image
                    source={v.category === "First Class" ? images.rideCar : images.car}
                    style={{ width: 42, height: 30, resizeMode: "contain" }}
                  />
                </View>
                <View>
                  <T bold size={16}>
                    {v.make} {v.model}
                  </T>
                  <T size={12} color={c.muted}>
                    Tier: {v.category}
                  </T>
                </View>
              </View>
              <StatusBadge status={v.status} />
            </View>
          </View>
        ))
      ) : (
        <View style={[s.card, { alignItems: "center", paddingVertical: 24 }]}>
          <T bold size={16}>
            No vehicles registered yet
          </T>
          <T size={13} color={c.muted}>
            Add your vehicle & insurance documents for review.
          </T>
        </View>
      )}

      <Btn icon="plus-circle" onPress={onOpenVehicleForm}>
        Register new vehicle
      </Btn>
    </View>
  );
}

export function PartnerEarningsTab({
  role,
  data,
  completedCount,
  onOpenRoleModal,
  onAccountConnected,
}) {
  return (
    <View style={s.group}>
      <T bold size={24}>
        Earnings & Wallet
      </T>

      {/* GoCab Driver Earnings Hero Card */}
      <View style={[pv.earningsCard, shadow.card]}>
        <ImageBackground
          source={images.profileBg}
          resizeMode="cover"
          imageStyle={{ borderTopLeftRadius: 16, borderTopRightRadius: 16 }}
          style={pv.earningsTop}
        >
          <T size={12} semi color="#CCCCCC">
            NET COMPLETED EARNINGS
          </T>
          <T weight="extra" tabular size={34} color={c.primary}>
            {money(data?.earnings?.net || 0)}
          </T>
          <T size={13} color={c.white}>
            {completedCount} completed {completedCount === 1 ? "job" : "jobs"} ·{" "}
            {role}
          </T>
        </ImageBackground>

        <View style={pv.earningsBottom}>
          <View>
            <T size={11} color={c.muted}>
              PLATFORM COMMISSION
            </T>
            <T bold tabular size={16}>
              {money(data?.earnings?.commission || 0)}
            </T>
          </View>
          <Pressable onPress={onOpenRoleModal} style={pv.rolePillDark}>
            <Icon name="repeat" size={14} color={c.white} />
            <T bold size={12} color={c.white}>
              Switch role
            </T>
          </Pressable>
        </View>
      </View>

      {data?.referrals && (
        <View style={s.card}>
          <T bold size={16}>
            Partner Referrals · {data.referrals.code}
          </T>
          <T size={13} color={c.muted}>
            {data.referrals.qualifying} qualifying jobs ·{" "}
            {money(data.referrals.earned)} earned
          </T>
          {data.referrals.campaigns.map((camp) => (
            <T key={camp.title} size={12} color={c.primaryText}>
              • {camp.title}: {money(camp.reward)} after {camp.target} completed
              jobs
            </T>
          ))}
        </View>
      )}

      <SignIn done={onAccountConnected} />
    </View>
  );
}

const pv = StyleSheet.create({
  driverHeader: {
    backgroundColor: c.primary,
    borderRadius: 20,
    padding: 16,
    gap: 14,
  },
  logo: {
    width: 40,
    height: 40,
    borderRadius: 12,
    backgroundColor: c.ink,
    resizeMode: "contain",
  },
  roleBtn: {
    flexDirection: "row",
    alignItems: "center",
    gap: 6,
    backgroundColor: c.ink,
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: 18,
  },
  statusBar: {
    backgroundColor: c.white,
    borderRadius: 24,
    paddingHorizontal: 14,
    paddingVertical: 10,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
  },
  statusDot: {
    width: 9,
    height: 9,
    borderRadius: 5,
  },
  toggleTrack: {
    width: 42,
    height: 24,
    borderRadius: 12,
    backgroundColor: c.border,
    padding: 3,
    justifyContent: "center",
  },
  toggleThumb: {
    width: 18,
    height: 18,
    borderRadius: 9,
    backgroundColor: c.white,
  },
  kpiGrid: {
    flexDirection: "row",
    flexWrap: "wrap",
    gap: 10,
  },
  kpiCard: {
    width: "48%",
    flexGrow: 1,
    backgroundColor: c.white,
    borderRadius: 14,
    padding: 14,
    borderWidth: 1,
    borderColor: c.border,
    gap: 6,
    overflow: "hidden",
    position: "relative",
  },
  kpiIconBox: {
    width: 32,
    height: 32,
    borderRadius: 10,
    backgroundColor: c.bg,
    alignItems: "center",
    justifyContent: "center",
  },
  kpiAccentBar: {
    position: "absolute",
    bottom: 0,
    left: 0,
    right: 0,
    height: 3.5,
    backgroundColor: c.primary,
  },
  emptyImg: {
    width: 130,
    height: 100,
    resizeMode: "contain",
    marginBottom: 6,
  },
  filterPill: {
    paddingHorizontal: 16,
    paddingVertical: 9,
    borderRadius: 20,
    backgroundColor: c.white,
    borderWidth: 1,
    borderColor: c.border,
  },
  filterPillActive: {
    backgroundColor: c.primary,
    borderColor: c.primary,
  },
  guideIcon: {
    width: 42,
    height: 42,
    borderRadius: 12,
    backgroundColor: c.primarySoft,
    alignItems: "center",
    justifyContent: "center",
  },
  vehThumb: {
    width: 54,
    height: 40,
    borderRadius: 10,
    backgroundColor: c.bg,
    alignItems: "center",
    justifyContent: "center",
  },
  earningsCard: {
    backgroundColor: c.white,
    borderRadius: 16,
    borderWidth: 1,
    borderColor: c.border,
    overflow: "hidden",
  },
  earningsTop: {
    padding: 20,
    backgroundColor: c.ink,
    gap: 4,
  },
  earningsBottom: {
    padding: 16,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
  },
  rolePillDark: {
    flexDirection: "row",
    alignItems: "center",
    gap: 6,
    backgroundColor: c.ink,
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: 18,
  },
  manifestBanner: {
    backgroundColor: c.primarySoft,
    borderRadius: 10,
    padding: 10,
  },
  manifestRow: {
    paddingVertical: 8,
    borderTopWidth: 1,
    borderTopColor: c.border,
    gap: 3,
  },
  swiftPill: {
    backgroundColor: c.primary,
    paddingHorizontal: 6,
    paddingVertical: 2,
    borderRadius: 6,
  },
});
