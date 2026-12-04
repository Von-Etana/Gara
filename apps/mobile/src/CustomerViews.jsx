import { useEffect, useState, useRef } from "react";
import {
  Image,
  ImageBackground,
  Pressable,
  ScrollView,
  StyleSheet,
  View,
  Animated,
  PanResponder,
} from "react-native";
import { getProfile, getWallet, topUpWallet, updateProfile } from "./lib/api";
import JobCard from "./JobCard";
import NigeriaMap from "./NigeriaMap";
import { findHub } from "./nigeriaPlaces";
import SignIn from "./SignIn";
import { images, money, shadow } from "./theme";
import { Btn, c, Icon, s, StatusBadge, T } from "./ui";

const CATEGORIES = [
  { key: "Ride", label: "Ride", image: images.taxiCar, kind: "Ride", cat: "Economy Ride" },
  { key: "Delivery", label: "Package", image: images.bike, kind: "Delivery", cat: "Economy Delivery" },
  { key: "VIP", label: "VIP Exec", image: images.vipExecutiveSource, kind: "Ride", cat: "VIP" },
  { key: "Schedule", label: "Schedule", image: images.rideCar, kind: "Ride", cat: "Economy Ride", schedule: 30 },
];

const ALL_SERVICES = [
  {
    kind: "Ride",
    cat: "Economy Ride",
    title: "Economy Ride",
    desc: "Affordable everyday trips across Nigerian cities",
    eta: "5–12 min",
    image: images.taxiCar,
  },
  {
    kind: "Ride",
    cat: "VIP",
    title: "VIP Executive",
    desc: "Premium comfort sedans with priority dispatch",
    eta: "4–10 min",
    image: images.vipExecutiveSource,
  },
  {
    kind: "Ride",
    cat: "First Class",
    title: "First Class",
    desc: "Flagship executive chauffeur experience",
    eta: "5–12 min",
    image: images.firstClassSource,
  },
  {
    kind: "Delivery",
    cat: "Swift",
    title: "Swift Priority",
    desc: "Express point-to-point parcel dispatch",
    eta: "15–25 min",
    image: images.bike,
  },
  {
    kind: "Delivery",
    cat: "Economy Delivery",
    title: "Economy Parcel",
    desc: "Reliable standard package & bulky courier",
    eta: "25–40 min",
    image: images.van,
  },
  {
    kind: "Delivery",
    cat: "Flexi",
    title: "Flexi Same-Day",
    desc: "Cost-optimized 5-hour batched delivery window",
    eta: "Within 5 hrs",
    image: images.truck,
  },
];

export function CustomerHome({
  role,
  data,
  activeJobs,
  selectedPickup,
  onStartBooking,
  onOpenActivity,
  onOpenRoleModal,
  act,
  pending,
}) {
  const [selectedCat, setSelectedCat] = useState("Ride");
  const [sheetOpen, setSheetOpen] = useState(true);
  // Animated refs are intentionally stable across renders for gesture tracking.
  // eslint-disable-next-line react-hooks/refs
  const sheetY = useRef(new Animated.Value(0)).current;
  // eslint-disable-next-line react-hooks/refs
  const pan = useRef(PanResponder.create({
    onMoveShouldSetPanResponder: (_, g) => Math.abs(g.dy) > 8,
    onPanResponderMove: (_, g) => sheetY.setValue(Math.max(-150, Math.min(120, g.dy))),
    onPanResponderRelease: (_, g) => {
      const open = g.dy < -35;
      setSheetOpen(open);
      Animated.spring(sheetY, { toValue: 0, useNativeDriver: true, bounciness: 5 }).start();
    },
  })).current;
  const isServicePartner = role === "Service Partner";
  const activeCatObj =
    CATEGORIES.find((item) => item.key === selectedCat) || CATEGORIES[0];
  const currentCity = findHub(selectedPickup)?.city || "Nigeria";
  const recentBookings = [...(data?.jobs || [])]
    .sort((a, b) => String(b.updated || "").localeCompare(String(a.updated || "")))
    .slice(0, 3);

  return (
    <View style={s.group}>
      {/* Map-first home surface with a Bolt-style draggable sheet */}
      <View style={cv.mapStage}>
      <View style={cv.mapBackground}>
      <NigeriaMap
        pickup={selectedPickup}
        height={440}
        onSelectPlace={(name) => {
          if (name === selectedPickup) return;
          onStartBooking({ kind: activeCatObj.kind, category: activeCatObj.cat, pickup: selectedPickup, destination: name, schedule: activeCatObj.schedule || 0 });
        }}
        badgeText={isServicePartner ? "Service Partner Desk · Nationwide" : "Drivers across Nigeria · Tap map"}
      />
      </View>
      <View style={[cv.topHeader, shadow.card]}>
        <View style={{ flex: 1 }}>
          <View style={s.row}>
            <Image source={images.garaLogo} style={cv.brandMark} />
            <View style={{ flex: 1 }}>
              <View style={s.row}>
                <T bold size={16} color={c.ink}>
                  Hello {data?.name?.split(" ")[0] || "there"}
                </T>
              </View>
              <T size={12} color={c.muted} numberOfLines={1}>
                {currentCity} · Current location
              </T>
            </View>
          </View>
        </View>

        <View style={cv.headerPill}>
          {onOpenRoleModal && <>
          <Pressable
            onPress={onOpenRoleModal}
            style={cv.roleBtn}
            accessibilityRole="button"
            accessibilityLabel="Switch account role"
          >
            <Icon
              name={isServicePartner ? "briefcase" : "repeat"}
              size={15}
              color={c.ink}
            />
            <T semi size={12} color={c.ink}>
              {isServicePartner ? "Partner" : "Role"}
            </T>
          </Pressable>
          <View style={cv.pillDivider} />
          <Pressable
            onPress={onOpenRoleModal}
            style={cv.avatarBtn}
            accessibilityRole="button"
          >
            <Image source={images.userAvatar} style={cv.avatarImg} />
          </Pressable>
          </>}
        </View>
      </View>

      {/* GoCab TopCategory Floating Card + "Where next?" Search */}
      {/* eslint-disable-next-line react-hooks/refs */}
      <Animated.View {...pan.panHandlers} style={[cv.sheetCard, shadow.card, { transform: [{ translateY: sheetY }] }, !sheetOpen && cv.sheetMinimized]}>
        <View style={cv.sheetHandle}><View style={cv.sheetHandleBar} /><T size={11} color={c.muted}>{sheetOpen ? "Swipe down to see the map" : "Swipe up to plan your trip"}</T></View>
        <ScrollView
          horizontal
          showsHorizontalScrollIndicator={false}
          contentContainerStyle={cv.catRow}
        >
          {CATEGORIES.map((item) => {
            const active = selectedCat === item.key;
            return (
              <Pressable
                key={item.key}
                onPress={() => setSelectedCat(item.key)}
                style={cv.catTab}
                accessibilityRole="tab"
                accessibilityState={{ selected: active }}
              >
                <View style={[cv.catIconBox, active && cv.catIconBoxActive]}>
                  <Image source={item.image} style={cv.catImg} />
                </View>
                <T
                  semi={active}
                  size={12}
                  color={active ? c.ink : c.muted}
                  style={{ marginTop: 4 }}
                >
                  {item.label}
                </T>
                <View
                  style={[
                    cv.catUnderline,
                    active && { backgroundColor: c.primary },
                  ]}
                />
              </Pressable>
            );
          })}
        </ScrollView>

        <View style={s.divider} />

        {/* GoCab "Where next?" Search Bar */}
        <Pressable
          disabled={!data}
          onPress={() =>
            onStartBooking({
              kind: activeCatObj.kind,
              category: activeCatObj.cat,
              pickup: selectedPickup,
              schedule: activeCatObj.schedule || 0,
            })
          }
          style={({ pressed }) => [
            cv.whereBox,
            { opacity: !data ? 0.5 : pressed ? 0.85 : 1 },
          ]}
          accessibilityRole="button"
        >
          <View style={cv.wherePinHalo}>
            <Icon name="map-pin" size={18} color={c.ink} />
          </View>
          <View style={{ flex: 1 }}>
            <T bold size={16} color={c.ink}>
              {isServicePartner
                ? "Create customer booking"
                : activeCatObj.kind === "Delivery"
                  ? "Send a package"
                  : "Where next?"}
            </T>
            <T size={12} color={c.muted}>
              Pickup from {selectedPickup} · Tap to choose destination
            </T>
          </View>
          <View style={cv.whereGoBtn}>
            <Icon name="arrow-right" size={16} color={c.primary} />
          </View>
        </Pressable>

        <View style={cv.recentCard}>
          <View style={s.between}>
            <View>
              <T semi size={12} color={c.regularText}>RECENT BOOKINGS</T>
              <T size={11} color={c.muted}>Your last 3 activities</T>
            </View>
            {!!onOpenActivity && (
              <Pressable onPress={onOpenActivity} style={cv.viewAllButton} accessibilityRole="button">
                <T semi size={12} color={c.tealDark}>View all</T>
                <Icon name="chevron-right" size={15} color={c.tealDark} />
              </Pressable>
            )}
          </View>
          {recentBookings.length ? recentBookings.map((job) => {
            const details = job.details || {};
            const icon = details.category?.toLowerCase().includes("delivery") || details.category === "Swift" || details.category === "Flexi" || details.category === "Economy Delivery" ? "package" : "navigation";
            const when = job.updated ? new Date(job.updated).toLocaleString(undefined, { month: "short", day: "numeric", hour: "numeric", minute: "2-digit" }) : "Booking activity";
            return (
              <View key={job.id} style={cv.recentRow}>
                <View style={cv.recentIcon}><Icon name={icon} size={16} color={c.tealDark} /></View>
                <View style={{ flex: 1, gap: 3 }}>
                  <View style={s.between}>
                    <T semi size={13} numberOfLines={1} style={{ flex: 1 }}>{details.category || "Gara booking"}</T>
                    <StatusBadge status={job.status} />
                  </View>
                  <T size={11} color={c.muted} numberOfLines={1}>{details.pickup || "Pickup"} → {details.destination || "Destination"}</T>
                  <T size={10} color={c.regularText}>{when}</T>
                </View>
              </View>
            );
          }) : (
            <View style={cv.recentEmpty}>
              <Icon name="clock" size={17} color={c.muted} />
              <T size={12} color={c.muted} style={{ flex: 1 }}>Your recent bookings will appear here.</T>
            </View>
          )}
        </View>
      {/* Active Bookings */}
      <View style={s.between}>
        <T bold size={18}>
          {isServicePartner ? "Active customer bookings" : "Current bookings"}
        </T>
        {activeJobs.length > 0 && (
          <View style={cv.countBadge}>
            <T bold size={12} color={c.ink}>
              {activeJobs.length} live
            </T>
          </View>
        )}
      </View>

      {activeJobs.length > 0 ? (
        activeJobs.map((j) => (
          <JobCard
            key={j.id}
            role={role}
            job={j}
            act={act}
            pending={pending}
          />
        ))
      ) : (
        <View style={[s.card, s.row]}>
          <View style={cv.emptyIcon}>
            <Icon name="clock" size={20} color={c.primaryDeep} />
          </View>
          <View style={{ flex: 1 }}>
            <T bold size={15}>
              No active bookings
            </T>
            <T size={13} color={c.muted}>
              Select a service above or tap a destination on the map to begin.
            </T>
          </View>
        </View>
      )}

      {/* GoCab Promotional Banners */}
      <T bold size={18}>
        Explore Gara services
      </T>
      <ScrollView
        horizontal
        showsHorizontalScrollIndicator={false}
        style={{ marginBottom: 4 }}
        contentContainerStyle={{ gap: 12, paddingVertical: 2 }}
      >
        <Pressable
          disabled={!data}
          onPress={() =>
            onStartBooking({
              kind: "Delivery",
              category: "Swift",
              pickup: selectedPickup,
            })
          }
          style={[cv.bannerCard, shadow.card]}
        >
          <Image source={images.packageBanner} style={cv.bannerImg} />
          <View style={cv.bannerFooter}>
            <View style={{ flex: 1, gap: 2 }}>
              <View style={cv.bannerPill}>
                <T bold size={10} color={c.ink}>
                  EXPRESS COURIER
                </T>
              </View>
              <T bold size={14} color={c.ink}>
                Swift & Economy Parcel
              </T>
            </View>
            <View style={cv.bannerArrow}>
              <Icon name="arrow-right" size={14} color={c.primary} />
            </View>
          </View>
        </Pressable>

        <Pressable
          disabled={!data}
          onPress={() =>
            onStartBooking({
              kind: "Ride",
              category: "First Class",
              pickup: selectedPickup,
            })
          }
          style={[cv.bannerCard, shadow.card]}
        >
          <Image source={images.rentalBanner} style={cv.bannerImg} />
          <View style={cv.bannerFooter}>
            <View style={{ flex: 1, gap: 2 }}>
              <View style={cv.bannerPill}>
                <T bold size={10} color={c.ink}>
                  EXECUTIVE TIER
                </T>
              </View>
              <T bold size={14} color={c.ink}>
                VIP & First Class Rides
              </T>
            </View>
            <View style={cv.bannerArrow}>
              <Icon name="arrow-right" size={14} color={c.primary} />
            </View>
          </View>
        </Pressable>
      </ScrollView>

      {/* GoCab Today's Offer / Referrals Ticket */}
      {data?.referrals && (
        <View style={[s.card, { padding: 0, overflow: "hidden" }]}>
          <ImageBackground
            source={images.offerBg}
            resizeMode="cover"
            style={cv.offerHeader}
          >
            <View style={s.between}>
              <View style={{ flex: 1 }}>
                <T bold size={12} color={c.ink}>
                  GARA REFERRAL REWARDS
                </T>
                <T weight="extra" size={20} color={c.ink}>
                  {money(data.referrals.earned)} earned
                </T>
              </View>
              <View style={cv.codePill}>
                <T bold size={13} color={c.white}>
                  {data.referrals.code}
                </T>
              </View>
            </View>
          </ImageBackground>
          <View style={{ padding: 14, gap: 6 }}>
            <T semi size={13} color={c.primaryText}>
              {data.referrals.qualifying} qualifying trips completed
            </T>
            {data.referrals.campaigns.map((camp) => (
              <T key={camp.title} size={12} color={c.muted}>
                • {camp.title}: {money(camp.reward)} after {camp.target} completed
                jobs
              </T>
            ))}
          </View>
        </View>
      )}

      {/* GoCab Signature Footer Watermark */}
      <View style={cv.footerBrand}>
        <T weight="extra" size={32} color={c.go}>
          #AllAboutYou
        </T>
        <T medium size={13} color={c.regularText}>
          Gara Mobility · Nationwide Nigeria Preview
        </T>
      </View>
      </Animated.View>
      </View>
    </View>
  );
}

export function ServicesTab({ data, selectedPickup, onStartBooking }) {
  return (
    <View style={s.group}>
      <View>
        <T bold size={24}>
          Services
        </T>
        <T size={13} color={c.muted}>
          Choose a ride class or parcel speed from {selectedPickup}
        </T>
      </View>

      <View style={cv.serviceGrid}>
        {ALL_SERVICES.map((svc) => (
          <Pressable
            key={svc.cat}
            disabled={!data}
            onPress={() =>
              onStartBooking({
                kind: svc.kind,
                category: svc.cat,
                pickup: selectedPickup,
              })
            }
            style={({ pressed }) => [
              cv.serviceCard,
              shadow.card,
              { opacity: pressed ? 0.85 : 1 },
            ]}
          >
            <View style={s.between}>
              <T bold size={15} style={{ flex: 1 }}>
                {svc.title}
              </T>
              <View style={cv.serviceArrow}>
                <Icon name="arrow-up-right" size={14} color={c.ink} />
              </View>
            </View>
            <T size={12} color={c.muted} numberOfLines={2}>
              {svc.desc}
            </T>
            <View style={cv.serviceCardFooter}>
              <View style={cv.etaBadge}>
                <T semi size={11} color={c.successDeep}>
                  {svc.eta}
                </T>
              </View>
              <Image source={svc.image} style={cv.serviceThumb} />
            </View>
          </Pressable>
        ))}
      </View>
    </View>
  );
}

export function ActivityTab({ jobs, role, act, pending }) {
  const [filter, setFilter] = useState("All");
  const filters = ["All", "Active", "Completed", "Cancelled"];

  const filtered = jobs.filter((j) => {
    if (filter === "Active") {
      return !["Completed", "Cancelled", "Returned"].includes(j.status);
    }
    if (filter === "Completed") return j.status === "Completed";
    if (filter === "Cancelled") {
      return ["Cancelled", "Delivery failed", "Returned"].includes(j.status);
    }
    return true;
  });

  return (
    <View style={s.group}>
      <View style={s.between}>
        <View>
          <T bold size={24}>
            My Rides & Orders
          </T>
          <T size={13} color={c.muted}>
            {jobs.length} total booking{jobs.length === 1 ? "" : "s"}
          </T>
        </View>
      </View>

      {/* GoCab RideStatus Horizontal Filter Pills */}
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
              style={[cv.filterPill, active && cv.filterPillActive]}
            >
              <T
                semi={active}
                size={13}
                color={active ? c.ink : c.muted}
              >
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
        <View style={[s.card, { alignItems: "center", paddingVertical: 32 }]}>
          <Image source={images.noRides} style={cv.noRidesImg} />
          <T bold size={17}>
            No {filter.toLowerCase()} bookings
          </T>
          <T size={13} color={c.muted} style={{ textAlign: "center" }}>
            Your {filter.toLowerCase()} trips and deliveries will appear here.
          </T>
        </View>
      )}
    </View>
  );
}

export function AccountTab({
  role,
  data,
  completedCount,
  onOpenRoleModal,
  onAccountConnected,
}) {
  const [wallet, setWallet] = useState(null);
  const [profile, setProfile] = useState({});
  const [topupBusy, setTopupBusy] = useState(false);

  useEffect(() => {
    getWallet(role)
      .then((res) => setWallet(res.wallet))
      .catch(() => {});
    getProfile(role)
      .then((res) => setProfile(res.profile || {}))
      .catch(() => {});
  }, [role]);

  async function saveProfile(patch) {
    try {
      const res = await updateProfile(role, patch);
      setProfile(res.profile || {});
    } catch {
      // Keep profile usable while offline; the next refresh retries sync.
    }
  }

  async function addFunds() {
    setTopupBusy(true);
    try {
      const res = await topUpWallet(role, 5000);
      setWallet(res.wallet);
    } catch {
      // ignore in offline preview
    } finally {
      setTopupBusy(false);
    }
  }

  return (
    <View style={s.group}>
      <T bold size={24}>
        Profile
      </T>

      {/* GoCab ProfileSetting Dark Hero Card + Yellow Wallet Bar */}
      <View style={[cv.profileCard, shadow.card]}>
        <ImageBackground
          source={images.profileBg}
          resizeMode="cover"
          imageStyle={{ borderTopLeftRadius: 16, borderTopRightRadius: 16 }}
          style={cv.profileBanner}
        >
          <View style={s.row}>
            <Image source={images.userAvatar} style={cv.profileAvatar} />
            <View style={{ flex: 1 }}>
              <T bold size={18} color={c.white}>
                {data?.name || "Gara account"}
              </T>
              <T size={12} color="#CCCCCC">
                {role} workspace · {data?.preview ? "Preview session" : "Verified"}
              </T>
            </View>
          </View>
        </ImageBackground>

        <View style={cv.walletBar}>
          <View>
            <T size={11} semi color={c.ink}>
              {role === "Service Partner" ? "SERVICE COMMISSION" : "GARA WALLET"}
            </T>
            <T weight="extra" tabular size={20} color={c.ink}>
              {role === "Service Partner"
                ? money(data?.earnings?.net || 0)
                : money(wallet?.balance ?? 0)}
            </T>
            <T size={11} color={c.charcoal}>
              {completedCount} completed trip{completedCount === 1 ? "" : "s"}
            </T>
          </View>
          <View style={s.row}>
            {role !== "Service Partner" && (
              <Pressable
                disabled={topupBusy}
                onPress={addFunds}
                style={[cv.switchPill, { backgroundColor: c.white }]}
              >
                <Icon name="plus" size={14} color={c.ink} />
                <T bold size={12} color={c.ink}>
                  {topupBusy ? "…" : "₦5,000"}
                </T>
              </Pressable>
            )}
            {onOpenRoleModal && <Pressable onPress={onOpenRoleModal} style={cv.switchPill}>
              <Icon name="repeat" size={14} color={c.white} />
              <T bold size={12} color={c.white}>
                Switch
              </T>
            </Pressable>}
          </View>
        </View>
      </View>

      {/* Referrals Card */}
      {data?.referrals && (
        <View style={s.card}>
          <View style={s.between}>
            <View style={s.row}>
              <Image source={images.promoCode} style={{ width: 28, height: 28, resizeMode: "contain" }} />
              <View>
                <T bold size={15}>
                  Referral code: {data.referrals.code}
                </T>
                <T size={12} color={c.muted}>
                  {data.referrals.qualifying} qualifying jobs ·{" "}
                  {money(data.referrals.earned)} earned
                </T>
              </View>
            </View>
          </View>
          <View style={s.divider} />
          {data.referrals.campaigns.map((camp) => (
            <View key={camp.title} style={s.between}>
              <T size={13} color={c.primaryText}>
                {camp.title} ({camp.target} jobs)
              </T>
              <T bold size={13} color={c.successDeep}>
                {money(camp.reward)}
              </T>
            </View>
          ))}
        </View>
      )}

      <View style={s.card}>
        <View style={s.between}>
          <View>
            <T bold size={16}>Your Gara activity</T>
            <T size={12} color={c.muted}>A quick view of your account usage</T>
          </View>
          <Icon name="bar-chart-2" size={20} color={c.tealDark} />
        </View>
        <View style={cv.profileStats}>
          <View style={cv.profileStat}><T weight="extra" size={20}>{completedCount}</T><T size={11} color={c.muted}>Completed</T></View>
          <View style={cv.profileStat}><T weight="extra" size={20}>{data?.jobs?.length || 0}</T><T size={11} color={c.muted}>Bookings</T></View>
          <View style={cv.profileStat}><T weight="extra" size={20}>{data?.roles?.length || 1}</T><T size={11} color={c.muted}>Workspaces</T></View>
        </View>
      </View>

      <View style={s.card}>
        <T bold size={16}>Account access</T>
        <View style={cv.profileRow}><View style={cv.profileRowIcon}><Icon name="shield" size={16} color={c.tealDark} /></View><View style={{ flex: 1 }}><T semi size={14}>Identity status</T><T size={12} color={c.muted}>{data?.preview ? "Preview account · limited data" : "Verified Gara account"}</T></View><StatusBadge status={data?.preview ? "Pending review" : "Approved"} /></View>
        <View style={s.divider} />
        <View style={cv.profileRow}><View style={cv.profileRowIcon}><Icon name="briefcase" size={16} color={c.tealDark} /></View><View style={{ flex: 1 }}><T semi size={14}>Active workspace</T><T size={12} color={c.muted}>{role}</T></View><Icon name="check-circle" size={18} color={c.success} /></View>
      </View>

      <View style={s.card}>
        <View style={s.between}><View><T bold size={16}>Personal details</T><T size={12} color={c.muted}>Keep your contact information up to date</T></View><Icon name="edit-2" size={18} color={c.tealDark} /></View>
        <View style={cv.detailRow}><Icon name="user" size={16} color={c.muted} /><View style={{ flex: 1 }}><T size={11} color={c.muted}>Full name</T><T semi size={14}>{data?.name || "Not added yet"}</T></View><Icon name="chevron-right" size={16} color={c.muted} /></View>
        <View style={s.divider} />
        <View style={cv.detailRow}><Icon name="mail" size={16} color={c.muted} /><View style={{ flex: 1 }}><T size={11} color={c.muted}>Email address</T><T semi size={14}>{profile.email || "Add an email for receipts"}</T></View><Icon name="chevron-right" size={16} color={c.muted} /></View>
        <View style={s.divider} />
        <View style={cv.detailRow}><Icon name="phone" size={16} color={c.muted} /><View style={{ flex: 1 }}><T size={11} color={c.muted}>Phone number</T><T semi size={14}>Verified phone</T></View><StatusBadge status="Approved" /></View>
      </View>

      <View style={s.card}>
        <T bold size={16}>Preferences & safety</T>
        <T size={12} color={c.muted} style={{ marginBottom: 4 }}>Make every Gara trip feel more like yours</T>
        {[["bell", "Notifications", profile.notifications === false ? "Notifications are off" : "Trip updates, offers and receipts"], ["map-pin", "Saved places", profile.saved_places?.length ? `${profile.saved_places.length} places saved` : "Home, work and favourite destinations"], ["shield", "Safety centre", profile.emergency_contacts?.length ? `${profile.emergency_contacts.length} emergency contacts` : "Emergency contacts and trip sharing"], ["globe", "Language", profile.language || "English (Nigeria)"]].map(([icon, title, subtitle]) => (
          <Pressable key={title} style={cv.preferenceRow} accessibilityRole="button" onPress={() => title === "Notifications" && saveProfile({ notifications: profile.notifications === false })}>
            <View style={cv.profileRowIcon}><Icon name={icon} size={16} color={c.tealDark} /></View>
            <View style={{ flex: 1 }}><T semi size={14}>{title}</T><T size={12} color={c.muted}>{subtitle}</T></View>
            <Icon name="chevron-right" size={17} color={c.muted} />
          </Pressable>
        ))}
      </View>

      <View style={cv.securityCard}>
        <View style={cv.securityIcon}><Icon name="lock" size={18} color={c.white} /></View>
        <View style={{ flex: 1 }}><T bold size={14}>Your account is protected</T><T size={12} color={c.muted}>OTP verification and secure sessions keep your Gara activity private.</T></View>
        <Icon name="check-circle" size={18} color={c.successDeep} />
      </View>

      {onOpenRoleModal && <Btn light icon="repeat" onPress={onOpenRoleModal}>
        Switch workspace role ({role})
      </Btn>}

      <View style={cv.helpCard}>
        <View style={cv.profileRowIcon}><Icon name="help-circle" size={18} color={c.ink} /></View>
        <View style={{ flex: 1 }}>
          <T bold size={14}>Need help?</T>
          <T size={12} color={c.muted}>Gara support is available for rides, deliveries, and account access.</T>
        </View>
        <Icon name="chevron-right" size={18} color={c.muted} />
      </View>

      <SignIn done={onAccountConnected} />

      <T size={12} color={c.muted} style={{ textAlign: "center" }}>
        Local preview · Sample Nigerian routes and tariffs
      </T>
    </View>
  );
}

const cv = StyleSheet.create({
  mapStage: { height: 440, position: "relative", marginHorizontal: -4 },
  mapBackground: { position: "absolute", top: 0, left: 0, right: 0, height: 440, overflow: "hidden", borderRadius: 22, backgroundColor: c.bg },
  profileStats: {
    flexDirection: "row",
    gap: 10,
  },
  profileStat: {
    flex: 1,
    backgroundColor: c.bg,
    borderRadius: 12,
    paddingVertical: 12,
    paddingHorizontal: 10,
    gap: 2,
  },
  profileRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
  },
  profileRowIcon: {
    width: 34,
    height: 34,
    borderRadius: 17,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: c.primarySoft,
  },
  detailRow: { flexDirection: "row", alignItems: "center", gap: 10, paddingVertical: 10 },
  preferenceRow: { flexDirection: "row", alignItems: "center", gap: 10, paddingVertical: 9 },
  securityCard: { flexDirection: "row", alignItems: "center", gap: 10, padding: 14, borderRadius: 16, backgroundColor: c.successBg, borderWidth: 1, borderColor: c.success },
  securityIcon: { width: 34, height: 34, borderRadius: 17, alignItems: "center", justifyContent: "center", backgroundColor: c.tealDark },
  helpCard: {
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
    padding: 14,
    borderRadius: 16,
    backgroundColor: c.primarySoft,
    borderWidth: 1,
    borderColor: c.primary,
  },
  topHeader: {
    position: "absolute",
    top: 12,
    left: 8,
    right: 8,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    gap: 10,
    backgroundColor: c.white,
    borderRadius: 18,
    paddingHorizontal: 14,
    paddingVertical: 11,
    borderWidth: 1,
    borderColor: c.border,
  },
  brandMark: {
    width: 38,
    height: 38,
    borderRadius: 10,
    backgroundColor: c.ink,
    resizeMode: "contain",
  },
  headerPill: {
    flexDirection: "row",
    alignItems: "center",
    backgroundColor: c.bg,
    borderRadius: 24,
    padding: 4,
    gap: 4,
  },
  roleBtn: {
    flexDirection: "row",
    alignItems: "center",
    gap: 5,
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: 18,
    backgroundColor: c.white,
  },
  pillDivider: {
    width: 1,
    height: 18,
    backgroundColor: c.border,
  },
  avatarBtn: {
    width: 32,
    height: 32,
    borderRadius: 16,
    overflow: "hidden",
  },
  avatarImg: {
    width: 32,
    height: 32,
    resizeMode: "cover",
  },
  sheetCard: {
    position: "absolute",
    top: 210,
    left: 0,
    right: 0,
    backgroundColor: c.white,
    borderRadius: 20,
    padding: 16,
    gap: 14,
    borderWidth: 1,
    borderColor: c.border,
  },
  sheetMinimized: { top: 382, height: 138, overflow: "hidden" },
  sheetHandle: { alignItems: "center", gap: 5, marginTop: -8, marginBottom: -2 },
  sheetHandleBar: { width: 42, height: 4, borderRadius: 4, backgroundColor: c.border },
  catRow: {
    gap: 10,
    paddingBottom: 2,
  },
  catTab: {
    width: 82,
    alignItems: "center",
  },
  catIconBox: {
    width: 68,
    height: 50,
    borderRadius: 14,
    backgroundColor: c.white,
    borderWidth: 1,
    borderColor: c.border,
    alignItems: "center",
    justifyContent: "center",
  },
  catIconBoxActive: {
    backgroundColor: c.bg,
    borderColor: c.primary,
  },
  catImg: {
    width: 44,
    height: 32,
    resizeMode: "contain",
  },
  catUnderline: {
    marginTop: 6,
    height: 3,
    width: 42,
    borderRadius: 2,
    backgroundColor: "transparent",
  },
  whereBox: {
    flexDirection: "row",
    alignItems: "center",
    gap: 12,
    backgroundColor: c.bottomSheet,
    borderRadius: 16,
    padding: 12,
    borderWidth: 1,
    borderColor: c.border,
  },
  wherePinHalo: {
    width: 42,
    height: 42,
    borderRadius: 21,
    backgroundColor: c.primary,
    borderWidth: 4,
    borderColor: c.primarySoft,
    alignItems: "center",
    justifyContent: "center",
  },
  whereGoBtn: {
    width: 34,
    height: 34,
    borderRadius: 17,
    backgroundColor: c.ink,
    alignItems: "center",
    justifyContent: "center",
  },
  recentCard: {
    gap: 10,
    backgroundColor: c.white,
    borderWidth: 1,
    borderColor: c.border,
    borderRadius: 16,
    padding: 12,
  },
  viewAllButton: { flexDirection: "row", alignItems: "center", gap: 2, paddingVertical: 5, paddingHorizontal: 7 },
  recentRow: { flexDirection: "row", alignItems: "center", gap: 10, borderTopWidth: 1, borderTopColor: c.divider, paddingTop: 10 },
  recentIcon: { width: 34, height: 34, borderRadius: 17, alignItems: "center", justifyContent: "center", backgroundColor: c.primarySoft },
  recentEmpty: { flexDirection: "row", alignItems: "center", gap: 8, paddingVertical: 10, borderTopWidth: 1, borderTopColor: c.divider },
  countBadge: {
    backgroundColor: c.primary,
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 14,
  },
  emptyIcon: {
    width: 42,
    height: 42,
    borderRadius: 12,
    backgroundColor: c.primarySoft,
    alignItems: "center",
    justifyContent: "center",
  },
  bannerCard: {
    width: 264,
    borderRadius: 16,
    backgroundColor: c.white,
    borderWidth: 1,
    borderColor: c.border,
    overflow: "hidden",
  },
  bannerImg: {
    width: "100%",
    height: 110,
    resizeMode: "cover",
  },
  bannerFooter: {
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
    padding: 12,
    backgroundColor: c.white,
  },
  bannerArrow: {
    width: 30,
    height: 30,
    borderRadius: 15,
    backgroundColor: c.ink,
    alignItems: "center",
    justifyContent: "center",
  },
  bannerPill: {
    alignSelf: "flex-start",
    backgroundColor: c.primary,
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 6,
  },
  offerHeader: {
    padding: 16,
  },
  codePill: {
    backgroundColor: c.ink,
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: 10,
  },
  footerBrand: {
    paddingVertical: 14,
    gap: 2,
  },
  serviceGrid: {
    flexDirection: "row",
    flexWrap: "wrap",
    gap: 12,
  },
  serviceCard: {
    width: "48%",
    flexGrow: 1,
    backgroundColor: c.white,
    borderRadius: 16,
    padding: 14,
    borderWidth: 1,
    borderColor: c.border,
    gap: 8,
  },
  serviceArrow: {
    width: 28,
    height: 28,
    borderRadius: 14,
    backgroundColor: c.primary,
    alignItems: "center",
    justifyContent: "center",
  },
  serviceCardFooter: {
    flexDirection: "row",
    alignItems: "flex-end",
    justifyContent: "space-between",
    marginTop: 4,
  },
  etaBadge: {
    backgroundColor: c.successBg,
    paddingHorizontal: 8,
    paddingVertical: 4,
    borderRadius: 8,
  },
  serviceThumb: {
    width: 54,
    height: 36,
    resizeMode: "contain",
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
  noRidesImg: {
    width: 140,
    height: 110,
    resizeMode: "contain",
    marginBottom: 8,
  },
  profileCard: {
    backgroundColor: c.white,
    borderRadius: 16,
    borderWidth: 1,
    borderColor: c.border,
    overflow: "hidden",
  },
  profileBanner: {
    padding: 18,
    backgroundColor: c.ink,
  },
  profileAvatar: {
    width: 54,
    height: 54,
    borderRadius: 27,
    borderWidth: 2,
    borderColor: c.primary,
  },
  walletBar: {
    backgroundColor: c.primary,
    paddingHorizontal: 16,
    paddingVertical: 14,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
  },
  switchPill: {
    flexDirection: "row",
    alignItems: "center",
    gap: 6,
    backgroundColor: c.ink,
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: 20,
  },
});
