import { useEffect, useState } from "react";
import { Image, ImageBackground, Pressable, ScrollView, StyleSheet, Switch, View } from "react-native";
import { getPartnerPayouts, getPilotManifest, requestPartnerWithdrawal, savePartnerPayoutAccount, updatePresence, updateProfile } from "./lib/api";
import JobCard from "./JobCard";
import { images, money, shadow } from "./theme";
import { Btn, c, Field, Icon, s, StatusBadge, T } from "./ui";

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
            <Image source={images.userAvatar} style={pv.partnerAvatar} />
            <View>
              <T bold size={17} color={c.ink}>
                Hello {data?.name?.split(" ")[0] || "there"}
              </T>
              <T size={12} color={c.charcoal}>
                {role} · Nationwide Nigeria
              </T>
            </View>
          </View>
          {onOpenRoleModal && <Pressable
            onPress={onOpenRoleModal}
            style={pv.roleBtn}
            accessibilityRole="button"
          >
            <Icon name="repeat" size={15} color={c.white} />
            <T bold size={12} color={c.white}>
              Role
            </T>
          </Pressable>}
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
  onOpenRoleModal,
  onAccountConnected,
}) {
  const [profile, setProfile] = useState(data?.profile || {});
  const [editingProfile, setEditingProfile] = useState(false);
  const [profileDraft, setProfileDraft] = useState({ name: data?.name || "", email: data?.profile?.email || "" });
  const [settingsDraft, setSettingsDraft] = useState({
    service_area: data?.profile?.service_area || "Nationwide Nigeria",
    working_hours: data?.profile?.working_hours || "",
    safety_enabled: data?.profile?.safety_enabled !== false,
  });
  const [range, setRange] = useState("All time");
  const [payouts, setPayouts] = useState(null);
  const [payoutLoading, setPayoutLoading] = useState(true);
  const [payoutError, setPayoutError] = useState("");
  const [accountEditing, setAccountEditing] = useState(false);
  const [accountDraft, setAccountDraft] = useState({ bank_name: "", account_name: "", account_number: "" });
  const [withdrawAmount, setWithdrawAmount] = useState("");
  const [payoutSaving, setPayoutSaving] = useState(false);
  const [saving, setSaving] = useState(false);
  const [saveMessage, setSaveMessage] = useState("");
  const [saveError, setSaveError] = useState("");
  const jobs = (data?.jobs || []).filter((job) => job.status === "Completed").sort((a, b) => new Date(b.updated || 0) - new Date(a.updated || 0));
  const [now] = useState(() => Date.now());
  const days = range === "Today" ? 1 : range === "7 days" ? 7 : range === "30 days" ? 30 : Infinity;
  const startOfToday = new Date(now);
  startOfToday.setHours(0, 0, 0, 0);
  const visibleJobs = jobs.filter((job) => {
    const timestamp = new Date(job.updated || 0).getTime();
    return range === "Today" ? timestamp >= startOfToday.getTime() : days === Infinity || (now - timestamp) <= days * 86400000;
  });
  const getJobNet = (job) => role === "Service Partner" ? Number(job.quote?.serviceCredit || 0) : Number(job.quote?.earnings || 0) + Number(job.waitCredit || 0);
  const periodEarnings = visibleJobs.reduce((sum, job) => sum + getJobNet(job), 0);
  useEffect(() => {
    let active = true;
    Promise.resolve().then(() => { if (active) setPayoutLoading(true); });
    getPartnerPayouts(role).then((result) => {
      if (active) setPayouts(result);
    }).catch((error) => {
      if (active) setPayoutError(error.message || "Payout information could not be loaded.");
    }).finally(() => {
      if (active) setPayoutLoading(false);
    });
    return () => { active = false; };
  }, [role]);

  async function savePatch(patch, successText = "Settings saved") {
    const previous = profile;
    const next = { ...profile, ...patch };
    setProfile(next);
    setSaving(true);
    setSaveError("");
    setSaveMessage("");
    try {
      const result = await updateProfile(role, patch);
      setProfile(result.profile || next);
      setSaveMessage(successText);
      return true;
    } catch (error) {
      setProfile(previous);
      setSaveError(error.message || "Could not save your changes. Please try again.");
      return false;
    } finally {
      setSaving(false);
    }
  }

  async function saveProfile() {
    const name = profileDraft.name.trim();
    if (!name) {
      setSaveMessage("");
      setSaveError("Enter your name before saving.");
      return;
    }
    const saved = await savePatch({ name, email: profileDraft.email.trim() || null }, "Profile updated");
    if (saved) {
      setEditingProfile(false);
      onAccountConnected?.();
    }
  }

  async function saveSettings() {
    await savePatch({
      service_area: settingsDraft.service_area.trim(),
      working_hours: settingsDraft.working_hours.trim(),
      safety_enabled: settingsDraft.safety_enabled,
    });
  }

  async function refreshPayouts() {
    const result = await getPartnerPayouts(role);
    setPayouts(result);
    return result;
  }

  async function submitPayoutAccount() {
    setPayoutSaving(true);
    setPayoutError("");
    try {
      const result = await savePartnerPayoutAccount(role, accountDraft);
      setPayouts((current) => ({ ...current, account: result.account }));
      setAccountDraft((current) => ({ ...current, account_number: "" }));
      setAccountEditing(false);
    } catch (error) {
      setPayoutError(error.message || "Bank details could not be saved.");
    } finally {
      setPayoutSaving(false);
    }
  }

  async function submitWithdrawal() {
    const amount = Number(String(withdrawAmount).replace(/[^0-9]/g, ""));
    if (!amount || amount < 1000) {
      setPayoutError("Enter a payout amount of at least ₦1,000.");
      return;
    }
    setPayoutSaving(true);
    setPayoutError("");
    try {
      await requestPartnerWithdrawal(role, amount);
      setWithdrawAmount("");
      await refreshPayouts();
    } catch (error) {
      setPayoutError(error.message || "Payout request could not be submitted.");
    } finally {
      setPayoutSaving(false);
    }
  }

  const allVehiclesApproved = role === "Mobility Partner" && (data?.vehicles || []).length > 0 && (data?.vehicles || []).every((vehicle) => vehicle.status === "Approved");
  const verificationLabel = role === "Mobility Partner"
    ? (allVehiclesApproved ? "Vehicle documents approved" : "Vehicle review required")
    : (profile.verification_status || "Status not provided");

  return (
    <View style={s.group}>
      <View style={s.between}>
        <View><T bold size={24}>Earnings & payouts</T><T size={13} color={c.muted}>Your completed work, balance and payout details</T></View>
        {onOpenRoleModal && <Pressable onPress={onOpenRoleModal} style={pv.rolePillDark}><Icon name="repeat" size={14} color={c.white} /><T bold size={12} color={c.white}>Switch role</T></Pressable>}
      </View>

      <View style={pv.rangeRow}>
        {["Today", "7 days", "30 days", "All time"].map((item) => <Pressable key={item} onPress={() => setRange(item)} style={[pv.rangeChip, range === item && pv.rangeChipActive]}><T semi={range === item} size={12} color={range === item ? c.ink : c.muted}>{item}</T></Pressable>)}
      </View>

      {/* GoCab Driver Earnings Hero Card */}
      <View style={[pv.earningsCard, shadow.card]}>
        <ImageBackground
          source={images.profileBg}
          resizeMode="cover"
          imageStyle={{ borderTopLeftRadius: 16, borderTopRightRadius: 16 }}
          style={pv.earningsTop}
        >
          <T size={12} semi color="#CCCCCC">
            {range.toUpperCase()} · COMPLETED EARNINGS
          </T>
          <T weight="extra" tabular size={34} color={c.primary}>
            {money(periodEarnings)}
          </T>
          <T size={13} color={c.white}>{visibleJobs.length} completed {visibleJobs.length === 1 ? "job" : "jobs"} in this period</T>
        </ImageBackground>

        <View style={pv.earningsBottom}>
          <View>
            <T size={11} color={c.muted}>ALL TIME NET</T>
            <T bold tabular size={16}>{money(data?.earnings?.net || 0)}</T>
          </View>
          <View style={{ alignItems: "flex-end" }}><T size={11} color={c.muted}>PLATFORM COMMISSION</T><T bold tabular size={16}>{money(data?.earnings?.commission || 0)}</T></View>
        </View>
      </View>

      <View style={pv.payoutBalance}>
        <View style={{ flex: 1 }}><T semi size={12} color={c.white}>AVAILABLE FOR PAYOUT</T><T weight="extra" size={26} tabular color={c.white}>{money(payouts?.available || 0)}</T><T size={11} color="#D5DED8">Pending requests reserve the requested amount</T></View>
        <Icon name="landmark" size={26} color={c.primary} />
      </View>

      <View style={s.card}>
        <View style={s.between}><View><T bold size={17}>Payout account</T><T size={12} color={c.muted}>Bank transfers are reviewed by Gara</T></View><Pressable onPress={() => { setPayoutError(""); setAccountEditing((value) => !value); }} style={pv.editButton}><Icon name={accountEditing ? "x" : "edit-2"} size={14} color={c.tealDark}/><T semi size={12} color={c.tealDark}>{accountEditing ? "Cancel" : payouts?.account ? "Update" : "Add bank"}</T></Pressable></View>
        {accountEditing ? <View style={{ gap: 10, marginTop: 12 }}>
          <Field label="Bank name" icon="home" value={accountDraft.bank_name} onChangeText={(bank_name) => setAccountDraft((prev) => ({ ...prev, bank_name }))} placeholder="e.g. Access Bank" maxLength={100}/>
          <Field label="Account name" icon="user" value={accountDraft.account_name} onChangeText={(account_name) => setAccountDraft((prev) => ({ ...prev, account_name }))} placeholder="Name registered with the bank" maxLength={120}/>
          <Field label="Account number" icon="hash" value={accountDraft.account_number} onChangeText={(account_number) => setAccountDraft((prev) => ({ ...prev, account_number: account_number.replace(/[^0-9]/g, "").slice(0, 20) }))} placeholder="10 digit account number" keyboardType="number-pad" maxLength={20}/>
          <T size={11} color={c.muted}>Your account number is encrypted before it is saved. Enter it again to replace existing details.</T>
          <Btn loading={payoutSaving} disabled={payoutSaving || !accountDraft.bank_name.trim() || !accountDraft.account_name.trim() || accountDraft.account_number.length < 10} onPress={submitPayoutAccount}>Save payout account</Btn>
        </View> : payouts?.account ? <View style={pv.payoutAccountRow}><View style={pv.settingIcon}><Icon name="credit-card" size={16} color={c.tealDark}/></View><View style={{ flex: 1 }}><T semi size={14}>{payouts.account.bank_name}</T><T size={12} color={c.muted}>{payouts.account.account_name} · •••• {payouts.account.account_last4}</T></View></View> : <View style={pv.emptyPayout}><Icon name="info" size={17} color={c.pending}/><T size={12} color={c.muted} style={{ flex: 1 }}>Add a bank account to request a payout.</T></View>}
        {!!payouts?.account && <View style={{ gap: 10, marginTop: 14 }}><Field label="Request payout (NGN)" icon="arrow-up-right" value={withdrawAmount} onChangeText={(value) => setWithdrawAmount(value.replace(/[^0-9]/g, ""))} placeholder="Enter amount · minimum ₦1,000" keyboardType="number-pad" maxLength={9}/><Btn variant="dark" loading={payoutSaving} disabled={payoutSaving || Number(withdrawAmount) < 1000 || Number(withdrawAmount) > Number(payouts?.available || 0)} onPress={submitWithdrawal}>Request payout</Btn></View>}
        {payoutLoading && <T size={12} color={c.muted}>Loading payout details…</T>}
        {!!payoutError && <T size={12} color={c.alert}>{payoutError}</T>}
      </View>

      <View style={s.card}>
        <View style={s.between}><View><T bold size={17}>Payout requests</T><T size={12} color={c.muted}>Track each request from review to payment</T></View><Icon name="clock" size={18} color={c.tealDark}/></View>
        {(payouts?.requests || []).length ? payouts.requests.map((request) => <View key={request.id} style={pv.transactionRow}><View style={pv.transactionIcon}><Icon name={request.status === "Paid" ? "check" : "arrow-up-right"} size={15} color={request.status === "Paid" ? c.successDeep : c.tealDark}/></View><View style={{ flex: 1 }}><T semi size={13}>Payout to {request.bank_name}</T><T size={11} color={c.muted}>{new Date(request.created_at).toLocaleDateString()} · •••• {request.account_number_last4}</T>{request.review_note && <T size={11} color={c.alert}>{request.review_note}</T>}</View><View style={{ alignItems: "flex-end", gap: 4 }}><T semi size={13}>{money(request.amount)}</T><StatusBadge status={request.status === "Pending review" ? "Pending review" : request.status === "Paid" ? "Completed" : request.status}/></View></View>) : <View style={pv.emptyPayout}><Icon name="inbox" size={17} color={c.muted}/><T size={12} color={c.muted} style={{ flex: 1 }}>No payout requests yet.</T></View>}
      </View>

      <View style={s.card}>
        <View style={s.between}><View><T bold size={17}>Earnings activity</T><T size={12} color={c.muted}>Completed bookings in {range.toLowerCase()}</T></View><Icon name="activity" size={18} color={c.tealDark}/></View>
        {visibleJobs.length ? visibleJobs.slice(0, 8).map((job) => <View key={job.id} style={pv.transactionRow}><View style={pv.transactionIcon}><Icon name={role === "Pilot" ? "package" : role === "Service Partner" ? "shopping-bag" : "navigation"} size={15} color={c.tealDark}/></View><View style={{ flex: 1 }}><T semi size={13}>{job.details?.category || (role === "Pilot" ? "Delivery" : "Ride")} · {String(job.id).slice(0, 8).toUpperCase()}</T><T size={11} color={c.muted}>{new Date(job.updated || 0).toLocaleDateString()} · Completed</T></View><T semi size={13} color={c.successDeep}>+{money(getJobNet(job))}</T></View>) : <View style={pv.emptyPayout}><Icon name="bar-chart-2" size={17} color={c.muted}/><T size={12} color={c.muted} style={{ flex: 1 }}>No completed work for this period.</T></View>}
        {visibleJobs.length > 8 && <T size={11} color={c.muted}>Showing the 8 most recent of {visibleJobs.length} completed bookings.</T>}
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

      {!!saveError && <View style={[s.card, { backgroundColor: c.alertBg, borderColor: c.alert }]}><T size={13} color={c.alert}>{saveError}</T></View>}
      {!!saveMessage && <View style={[s.card, { backgroundColor: c.successBg, borderColor: c.success }]}><T size={13} color={c.successDeep}>{saveMessage}</T></View>}

      <View style={s.card}>
        <View style={s.between}>
          <View><T bold size={17}>Partner profile</T><T size={12} color={c.muted}>Your identity and contact details</T></View>
          <Pressable accessibilityRole="button" onPress={() => { setSaveError(""); setSaveMessage(""); setProfileDraft({ name: profile.name || data?.name || "", email: profile.email || "" }); setEditingProfile((value) => !value); }} style={pv.editButton}>
            <Icon name={editingProfile ? "x" : "edit-2"} size={14} color={c.tealDark} /><T semi size={12} color={c.tealDark}>{editingProfile ? "Cancel" : "Edit"}</T>
          </Pressable>
        </View>
        {editingProfile ? <View style={{ gap: 12, marginTop: 14 }}>
          <Field label="Full name" icon="user" value={profileDraft.name} onChangeText={(name) => setProfileDraft((current) => ({ ...current, name }))} placeholder="Your full name" autoCapitalize="words" maxLength={100} />
          <Field label="Email for receipts" icon="mail" value={profileDraft.email} onChangeText={(email) => setProfileDraft((current) => ({ ...current, email }))} placeholder="name@example.com" keyboardType="email-address" autoCapitalize="none" maxLength={160} />
          <Btn loading={saving} disabled={saving} onPress={saveProfile}>Save profile</Btn>
        </View> : <View style={pv.settingRow}><Icon name="user" size={16} color={c.tealDark} /><View style={{ flex: 1 }}><T size={11} color={c.muted}>Account name</T><T semi size={14}>{profile.name || data?.name || "Preview account"}</T><T size={12} color={c.muted}>{profile.email || "Add an email for receipts"}</T></View></View>}
        <View style={s.divider} />
        <View style={pv.settingRow}><Icon name="shield" size={16} color={c.tealDark} /><View style={{ flex: 1 }}><T size={11} color={c.muted}>Verification & compliance</T><T semi size={14}>{verificationLabel}</T></View>{role === "Mobility Partner" && <StatusBadge status={allVehiclesApproved ? "Approved" : "Pending review"} />}</View>
        <View style={s.divider} />
        <View style={pv.settingRow}><Icon name="briefcase" size={16} color={c.tealDark} /><View style={{ flex: 1 }}><T size={11} color={c.muted}>Active role</T><T semi size={14}>{role}</T></View><Icon name="repeat" size={17} color={c.muted} /></View>
      </View>

      <View style={s.card}>
        <T bold size={17}>Partner settings</T>
        <T size={12} color={c.muted}>Manage your work preferences and account details</T>
        <View style={pv.settingRow}>
          <View style={pv.settingIcon}><Icon name="bell" size={15} color={c.tealDark} /></View><View style={{ flex: 1 }}><T semi size={14}>Push notifications</T><T size={12} color={c.muted}>{profile.notifications === false ? "Off · updates remain in your Gara inbox" : "New requests, updates and payouts"}</T></View><Switch value={profile.notifications !== false} onValueChange={(value) => savePatch({ notifications: value }, "Notification preference updated")} disabled={saving} trackColor={{ false: c.border, true: c.teal }} thumbColor={c.white} />
        </View>
        <View style={s.divider} />
        <Field label="Service area" icon="map-pin" value={settingsDraft.service_area} onChangeText={(service_area) => setSettingsDraft((current) => ({ ...current, service_area }))} placeholder="e.g. Ikeja and Lagos Mainland" maxLength={100} />
        <Field label="Working hours" icon="clock" value={settingsDraft.working_hours} onChangeText={(working_hours) => setSettingsDraft((current) => ({ ...current, working_hours }))} placeholder="e.g. 8:00 AM – 6:00 PM" maxLength={100} />
        <View style={pv.settingRow}>
          <View style={pv.settingIcon}><Icon name="shield" size={15} color={c.tealDark} /></View><View style={{ flex: 1 }}><T semi size={14}>Safety and privacy</T><T size={12} color={c.muted}>{settingsDraft.safety_enabled ? "Safety features enabled" : "Safety features paused"}</T></View><Switch value={settingsDraft.safety_enabled} onValueChange={(value) => setSettingsDraft((current) => ({ ...current, safety_enabled: value }))} trackColor={{ false: c.border, true: c.teal }} thumbColor={c.white} />
        </View>
        <Btn loading={saving} disabled={saving} onPress={saveSettings}>Save settings</Btn>
      </View>

      <View style={pv.supportCard}><Icon name="help-circle" size={20} color={c.ink} /><View style={{ flex: 1 }}><T bold size={14}>Partner support</T><T size={12} color={c.muted}>Get help with verification, trips, delivery exceptions or payouts. Include your booking reference when contacting Gara support.</T></View><Icon name="chevron-right" size={18} color={c.muted} /></View>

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
  partnerAvatar: { width: 40, height: 40, borderRadius: 20, resizeMode: "cover", marginRight: 4 },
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
  rangeRow: { flexDirection: "row", flexWrap: "wrap", gap: 8 },
  rangeChip: { paddingHorizontal: 13, paddingVertical: 8, borderRadius: 18, backgroundColor: c.white, borderWidth: 1, borderColor: c.border },
  rangeChipActive: { backgroundColor: c.primary, borderColor: c.primary },
  payoutBalance: { flexDirection: "row", alignItems: "center", justifyContent: "space-between", padding: 18, borderRadius: 16, backgroundColor: c.ink },
  payoutAccountRow: { flexDirection: "row", alignItems: "center", gap: 10, paddingTop: 14 },
  emptyPayout: { flexDirection: "row", alignItems: "center", gap: 9, paddingVertical: 14 },
  transactionRow: { flexDirection: "row", alignItems: "center", gap: 10, paddingVertical: 11, borderTopWidth: 1, borderTopColor: c.divider },
  transactionIcon: { width: 34, height: 34, borderRadius: 17, alignItems: "center", justifyContent: "center", backgroundColor: c.primarySoft },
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
  settingRow: { flexDirection: "row", alignItems: "center", gap: 10, paddingVertical: 10 },
  editButton: { flexDirection: "row", alignItems: "center", gap: 6, borderWidth: 1, borderColor: c.border, borderRadius: 18, paddingHorizontal: 11, paddingVertical: 7 },
  settingIcon: { width: 32, height: 32, borderRadius: 16, alignItems: "center", justifyContent: "center", backgroundColor: c.primarySoft },
  supportCard: { flexDirection: "row", alignItems: "center", gap: 10, padding: 14, borderRadius: 16, backgroundColor: c.primarySoft, borderWidth: 1, borderColor: c.primary },
  swiftPill: {
    backgroundColor: c.primary,
    paddingHorizontal: 6,
    paddingVertical: 2,
    borderRadius: 6,
  },
});
