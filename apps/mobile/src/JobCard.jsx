import { useEffect, useState } from "react";
import { Image, Pressable, StyleSheet, View } from "react-native";
import {
  batchFlexiOrder,
  getPackageDetails,
  rateOrder,
  reportDeliveryException,
  submitDeliveryProof,
  triggerSos,
} from "./lib/api";
import Waiting from "./Waiting";
import { images, money } from "./theme";
import {
  Btn,
  c,
  Field,
  Icon,
  RouteTimeline,
  s,
  StatusBadge,
  T,
} from "./ui";

const isPartnerRole = (r) => ["Pilot", "Mobility Partner"].includes(r);

const nextStatus = {
  Requested: "Accepted",
  Accepted: "Arrived",
  Arrived: "In progress",
  "In progress": "Completed",
  "Delivery failed": "Returned",
  "At destination": "Completed",
};

const actionLabels = {
  Accepted: "Accept request",
  Arrived: "Mark arrival",
  "In progress": "Confirm pickup",
  Completed: "Complete job",
  Returned: "Confirm return",
  "At destination": "Arrive at delivery point",
};

const categoryThumb = (cat) => {
  if (cat === "Swift") return images.bike;
  if (cat === "Economy Delivery") return images.van;
  if (cat === "Flexi") return images.truck;
  if (cat === "First Class" || cat === "VIP") return images.rideCar;
  return images.taxiCar;
};

export default function JobCard({ job, role, act, pending }) {
  const [note, setNote] = useState("");
  const [support, setSupport] = useState(false);
  const [message, setMessage] = useState("");
  const [rating, setRating] = useState(0);
  const [sosSent, setSosSent] = useState(false);
  const [deliveryPackage, setDeliveryPackage] = useState(null);
  const [handoverOtp, setHandoverOtp] = useState("");
  const [recipientName, setRecipientName] = useState("");
  const [barcode, setBarcode] = useState("");
  const [conditionNote, setConditionNote] = useState("");
  const [proofBusy, setProofBusy] = useState(false);
  const [proofStatus, setProofStatus] = useState("");
  const [showExceptionForm, setShowExceptionForm] = useState(false);
  const [exceptionReason, setExceptionReason] = useState("recipient_unavailable");
  const [initiateReturn, setInitiateReturn] = useState(false);
  const { details: d, quote: q, status } = job;
  const partner = isPartnerRole(role);
  const isDelivery = ["Swift", "Economy Delivery", "Flexi"].includes(d.category);
  const isSwift = d.category === "Swift";

  useEffect(() => {
    if (!isDelivery) return;
    if (partner && status === "Requested") return;
    getPackageDetails(role, job.id).then(setDeliveryPackage).catch(() => {});
  }, [isDelivery, job.id, partner, role, status]);

  const action =
    role === "Pilot" && status === "In progress"
      ? "At destination"
      : nextStatus[status];

  const displayAmount = partner
    ? q.earnings + job.waitCredit
    : q.fare + job.waitFee;

  return (
    <View style={[s.card, isSwift && status === "Requested" && jc.swiftBorder]}>
      {/* Card Header: Vehicle Thumbnail + Category + Price + Status */}
      <View style={s.between}>
        <View style={s.row}>
          <View style={jc.thumbBox}>
            <Image source={categoryThumb(d.category)} style={jc.thumbImg} />
          </View>
          <View>
            <View style={s.row}>
              <T bold size={15}>
                {d.category}
              </T>
              {isSwift && (
                <View style={jc.swiftTag}>
                  <T bold size={10} color={c.ink}>
                    PRIORITY
                  </T>
                </View>
              )}
            </View>
            <T size={12} color={c.muted}>
              {q.distance} km ·{" "}
              {role === "Pilot" || d.handling !== "Handy"
                ? `${d.handling} package`
                : `${d.passengers} pax · ${d.bags} bag(s)`}
            </T>
          </View>
        </View>

        <View style={{ alignItems: "flex-end", gap: 4 }}>
          <T bold tabular size={17} color={partner ? c.successDeep : c.ink}>
            {money(displayAmount)}
          </T>
          <StatusBadge status={status} />
        </View>
      </View>

      <View style={s.dashedDivider} />

      {/* GoCab Route Timeline */}
      <RouteTimeline
        pickup={d.pickup}
        stop={d.stop}
        destination={d.destination}
        compact
      />

      {/* Metadata pills */}
      {(!!d.schedule || !!d.customer || !!d.notes || partner || role === "Service Partner") && (
        <View style={jc.metaBox}>
          {partner && (
            <View style={s.between}>
              <T size={12} color={c.muted}>
                Trip fare {money(q.fare)} · Commission {money(q.commission)}
              </T>
              <T semi size={12} color={c.successDeep}>
                Net {money(q.earnings)}
              </T>
            </View>
          )}
          {role === "Service Partner" && (
            <T semi size={12} color={c.successDeep}>
              Service partner commission · {money(q.serviceCredit)}
              {d.customer ? ` · Ref: ${d.customer}` : ""}
            </T>
          )}
          {!!d.schedule && (
            <T size={12} color={c.schedule}>
              Scheduled pickup ·{" "}
              {d.scheduled_at ? d.scheduled_at : `${d.schedule} min after booking`}
            </T>
          )}
          {!!d.notes && (
            <T size={12} color={c.muted}>
              Note: {d.notes}
            </T>
          )}
        </View>
      )}

      {/* Customer Arrival & Waiting Confirmation */}
      {["Arrived", "At destination"].includes(status) && !partner && (
        <View style={jc.arrivalBox}>
          <View style={s.row}>
            <View style={jc.arrivalDot} />
            <T bold size={14} color={c.ink}>
              Your partner has arrived
            </T>
          </View>
          <T size={13} color={c.muted}>
            {job.waitReason
              ? `Waiting waived: ${job.waitReason}`
              : job.waitStart
                ? "Free waiting started from your acknowledgement."
                : "Confirm only when your partner is at the agreed meeting point."}
          </T>
          {job.waitStart && !job.waitReason && <Waiting job={job} />}
          {!job.waitStart && !job.waitReason && (
            <Btn
              disabled={pending}
              icon="check"
              onPress={() =>
                act(job, "Acknowledge arrival", "Customer confirmed arrival")
              }
            >
              Confirm arrival
            </Btn>
          )}
          {!job.waitReason && (
            <Btn
              light
              small
              disabled={pending}
              onPress={() =>
                act(job, "Waive waiting", "Pickup access or location disputed")
              }
            >
              Report pickup issue & waive waiting
            </Btn>
          )}
        </View>
      )}

      {/* Completed Waiting Breakdown */}
      {status === "Completed" && (job.waitSeconds > 0 || job.waitingStages?.length > 0) && (
        <View style={jc.receiptBox}>
          <T semi size={12} color={c.muted}>
            Waiting · {Math.floor(job.waitSeconds / 60)} min ·{" "}
            {money(job.waitFee)} charged · {money(job.waitCredit)} partner credit
          </T>
          {job.waitingStages?.map((w) => (
            <T key={w.stage} size={12} color={c.muted}>
              {w.stage} · {Math.floor(w.seconds / 60)} min · {money(w.fee)}
              {w.reason ? ` · ${w.reason}` : ""}
            </T>
          ))}
        </View>
      )}

      {/* Pilot Evidence Input */}
      {role === "Pilot" &&
        ["Arrived", "At destination", "In progress", "Delivery failed"].includes(
          status,
        ) && (
          <Field
            label="Handover or incident record"
            icon="edit-3"
            value={note}
            onChangeText={setNote}
            placeholder="Record recipient name or delivery evidence"
          />
        )}

      {/* Customer / Service Partner Delivery Tracking & Handover OTPs */}
      {isDelivery && deliveryPackage?.package && !partner && (
        <View style={jc.proofBox}>
          <View style={s.between}>
            <T semi size={12}>
              Package · {deliveryPackage.package.tracking_code}
            </T>
            <T size={11} color={c.muted}>
              {deliveryPackage.package.status}
              {deliveryPackage.package.batch_sequence
                ? ` · Stop #${deliveryPackage.package.batch_sequence}`
                : ""}
            </T>
          </View>
          <T size={12} color={c.muted}>
            Barcode: {deliveryPackage.package.barcode_value}
          </T>
          {(deliveryPackage.package.pickup_otp || deliveryPackage.package.recipient_otp) && (
            <View style={s.row}>
              {deliveryPackage.package.pickup_otp && (
                <T bold size={12} color={c.ink}>
                  Pickup OTP: {deliveryPackage.package.pickup_otp}
                </T>
              )}
              {deliveryPackage.package.recipient_otp && (
                <T bold size={12} color={c.successDeep}>
                  Delivery OTP: {deliveryPackage.package.recipient_otp}
                </T>
              )}
            </View>
          )}
        </View>
      )}

      {role === "Pilot" && deliveryPackage?.package && (
        <View style={jc.receiptBox}>
          <View style={s.between}>
            <T semi size={12}>
              {deliveryPackage.package.tracking_code} · {deliveryPackage.package.barcode_value}
            </T>
            {deliveryPackage.package.batch_sequence ? (
              <T semi size={11} color={c.primaryDeep}>
                Flexi #{deliveryPackage.package.batch_sequence}
              </T>
            ) : null}
          </View>
          {d.category === "Flexi" &&
            ["Accepted", "Arrived", "In progress"].includes(status) &&
            !deliveryPackage.package.batch_id && (
              <Btn
                variant="outline"
                small
                disabled={proofBusy}
                icon="layers"
                onPress={async () => {
                  setProofBusy(true);
                  setProofStatus("");
                  try {
                    await batchFlexiOrder(role, job.id);
                    setDeliveryPackage(await getPackageDetails(role, job.id));
                    setProofStatus("Added to your active Flexi batch.");
                  } catch (e) {
                    setProofStatus(e.message || "Unable to batch this Flexi package.");
                  } finally {
                    setProofBusy(false);
                  }
                }}
              >
                Add to Flexi batch
              </Btn>
            )}
        </View>
      )}

      {role === "Pilot" && deliveryPackage?.package &&
        ["In progress", "At destination", "Delivery failed"].includes(status) && (
          <View style={jc.proofBox}>
            <T semi size={12}>Handover proof · {deliveryPackage.package.tracking_code}</T>
            {!!proofStatus && (
              <T size={12} color={c.primaryDeep}>
                {proofStatus}
              </T>
            )}
            <Field
              label="Pickup or recipient OTP"
              icon="key"
              value={handoverOtp}
              onChangeText={setHandoverOtp}
              keyboardType="number-pad"
              placeholder="Enter 4-6 digit OTP"
            />
            <Field
              label="Barcode scan (optional)"
              icon="hash"
              value={barcode}
              onChangeText={setBarcode}
              placeholder="Scan or enter GARA-BC code"
            />
            {status !== "In progress" && (
              <>
                <Field
                  label="Recipient name"
                  icon="user"
                  value={recipientName}
                  onChangeText={setRecipientName}
                  placeholder="Who received the package?"
                />
                <Field
                  label="Condition note (optional)"
                  icon="edit-3"
                  value={conditionNote}
                  onChangeText={setConditionNote}
                  placeholder="Package condition at handover"
                />
              </>
            )}
            <Btn
              small
              disabled={proofBusy || (handoverOtp.length < 4 && !barcode && !recipientName)}
              icon="check-circle"
              onPress={async () => {
                setProofBusy(true);
                setProofStatus("");
                const stage =
                  status === "In progress"
                    ? "pickup"
                    : status === "Delivery failed"
                      ? "return"
                      : "delivery";
                try {
                  await submitDeliveryProof(role, job.id, {
                    stage,
                    otp_code: handoverOtp || undefined,
                    recipient_name: recipientName || undefined,
                    barcode_scanned: barcode || undefined,
                    condition_note: conditionNote || undefined,
                  });
                  setHandoverOtp("");
                  setRecipientName("");
                  setBarcode("");
                  setConditionNote("");
                  setDeliveryPackage(await getPackageDetails(role, job.id));
                  setProofStatus(`${stage} proof recorded.`);
                } catch (e) {
                  setProofStatus(e.message || "Proof verification failed.");
                } finally {
                  setProofBusy(false);
                }
              }}
            >
              Submit {status === "In progress" ? "pickup" : status === "Delivery failed" ? "return" : "delivery"} proof
            </Btn>
          </View>
        )}

      {/* Action Buttons */}
      <View style={{ gap: 8 }}>
        {partner && action && (
          <Btn
            variant={status === "Requested" ? "primary" : "dark"}
            disabled={pending}
            icon={status === "Requested" ? "check-circle" : "arrow-right"}
            onPress={() => act(job, action, note)}
          >
            {actionLabels[action]}
          </Btn>
        )}

        {role === "Pilot" &&
          ["In progress", "At destination"].includes(status) && (
            <>
              <Btn
                variant="outline"
                small
                disabled={pending}
                icon="alert-triangle"
                onPress={() => setShowExceptionForm((v) => !v)}
              >
                {showExceptionForm ? "Hide failed delivery form" : "Report failed delivery"}
              </Btn>
              {showExceptionForm && (
                <View style={jc.proofBox}>
                  <T semi size={12}>Failed delivery reason</T>
                  <View style={[s.row, { flexWrap: "wrap" }]}>
                    {[
                      ["recipient_unavailable", "Recipient unavailable"],
                      ["wrong_address", "Wrong address"],
                      ["damaged", "Damaged"],
                      ["refused", "Refused"],
                    ].map(([code, label]) => (
                      <Pressable
                        key={code}
                        onPress={() => setExceptionReason(code)}
                        style={[
                          jc.reasonChip,
                          exceptionReason === code && jc.reasonChipActive,
                        ]}
                      >
                        <T
                          semi={exceptionReason === code}
                          size={11}
                          color={exceptionReason === code ? c.ink : c.muted}
                        >
                          {label}
                        </T>
                      </Pressable>
                    ))}
                  </View>
                  <Pressable
                    onPress={() => setInitiateReturn((v) => !v)}
                    style={s.row}
                  >
                    <Icon
                      name={initiateReturn ? "check-square" : "square"}
                      size={16}
                      color={c.ink}
                    />
                    <T size={12}>Initiate return-to-sender immediately</T>
                  </Pressable>
                  <Btn
                    small
                    disabled={proofBusy || pending}
                    icon="alert-circle"
                    onPress={async () => {
                      setProofBusy(true);
                      setProofStatus("");
                      try {
                        await reportDeliveryException(role, job.id, {
                          reason_code: exceptionReason,
                          notes: note || exceptionReason.replaceAll("_", " "),
                          initiate_return: initiateReturn,
                        });
                        setShowExceptionForm(false);
                        await act(
                          job,
                          initiateReturn ? "Returned" : "Delivery failed",
                          note || exceptionReason,
                        );
                      } catch (e) {
                        setProofStatus(e.message || "Could not record delivery exception.");
                      } finally {
                        setProofBusy(false);
                      }
                    }}
                  >
                    Confirm {initiateReturn ? "return" : "failed delivery"}
                  </Btn>
                </View>
              )}
            </>
          )}

        {!partner && ["Requested", "Accepted"].includes(status) && (
          <Btn
            variant="outline"
            small
            disabled={pending}
            onPress={() => act(job, "Cancelled", "Customer cancellation")}
          >
            Cancel booking
          </Btn>
        )}
      </View>

      {/* Support Thread Drawer & Safety/Rating */}
      {status === "Completed" && !partner && (
        <View style={jc.ratingBox}>
          <View style={s.between}>
            <T semi size={13}>
              {rating ? `Rated ${rating}/5` : "Rate this trip"}
            </T>
            <View style={s.row}>
              {[1, 2, 3, 4, 5].map((star) => (
                <Pressable
                  key={star}
                  onPress={() => {
                    setRating(star);
                    rateOrder(role, job.id, star).catch(() => {});
                  }}
                  accessibilityLabel={`Rate ${star} stars`}
                >
                  <Icon
                    name="star"
                    size={18}
                    color={star <= rating ? c.primaryDeep : c.go}
                  />
                </Pressable>
              ))}
            </View>
          </View>
        </View>
      )}

      {["Arrived", "In progress", "At destination"].includes(status) && (
        <Pressable
          onPress={() => {
            setSosSent(true);
            triggerSos(role, job.id, "Safety SOS triggered from active booking").catch(() => {});
          }}
          style={[jc.sosBtn, sosSent && { backgroundColor: c.alert }]}
          accessibilityRole="button"
        >
          <Icon name="shield" size={14} color={sosSent ? c.white : c.alert} />
          <T bold size={12} color={sosSent ? c.white : c.alert}>
            {sosSent ? "SOS Alert Sent to Operations" : "Safety SOS"}
          </T>
        </Pressable>
      )}

      {(status !== "Requested" || !partner) && (
        <View style={{ gap: 10 }}>
          <Pressable
            accessibilityRole="button"
            style={jc.supportBtn}
            onPress={() => setSupport(!support)}
          >
            <Icon name="message-circle" size={15} color={c.muted} />
            <T semi size={13} color={c.muted}>
              {support
                ? "Hide booking support"
                : job.reports?.length
                  ? `Booking support (${job.reports.length})`
                  : "Booking support"}
            </T>
            <Icon
              name={support ? "chevron-up" : "chevron-down"}
              size={15}
              color={c.muted}
            />
          </Pressable>

          {support && (
            <View style={jc.supportDrawer}>
              {job.reports?.map((r, i) => (
                <View key={i} style={jc.reportItem}>
                  <T semi size={12} color={c.primaryText}>
                    {r.status} · {r.message}
                  </T>
                  {!!r.reply && (
                    <T size={12} color={c.successDeep}>
                      Reply: {r.reply}
                    </T>
                  )}
                </View>
              ))}
              <Field
                label="Report an issue"
                value={message}
                onChangeText={setMessage}
                placeholder="Describe what happened"
              />
              <Btn
                variant="dark"
                small
                disabled={pending || message.trim().length < 3}
                onPress={async () => {
                  if (await act(job, "Support", message)) setMessage("");
                }}
              >
                Send report
              </Btn>
            </View>
          )}
        </View>
      )}
    </View>
  );
}

const jc = StyleSheet.create({
  swiftBorder: {
    borderColor: c.primary,
    borderWidth: 1.5,
  },
  thumbBox: {
    width: 46,
    height: 46,
    borderRadius: 12,
    backgroundColor: c.bg,
    alignItems: "center",
    justifyContent: "center",
  },
  thumbImg: {
    width: 34,
    height: 34,
    resizeMode: "contain",
  },
  swiftTag: {
    backgroundColor: c.primary,
    paddingHorizontal: 6,
    paddingVertical: 2,
    borderRadius: 6,
  },
  metaBox: {
    backgroundColor: c.bottomSheet,
    padding: 10,
    borderRadius: 10,
    gap: 4,
  },
  arrivalBox: {
    backgroundColor: c.primarySoft,
    borderWidth: 1,
    borderColor: "#F5D97E",
    borderRadius: 14,
    padding: 12,
    gap: 10,
  },
  arrivalDot: {
    width: 8,
    height: 8,
    borderRadius: 4,
    backgroundColor: c.success,
  },
  receiptBox: {
    backgroundColor: c.bottomSheet,
    padding: 10,
    borderRadius: 10,
    gap: 3,
  },
  proofBox: {
    backgroundColor: c.primarySoft,
    borderWidth: 1,
    borderColor: "#F5D97E",
    padding: 10,
    borderRadius: 12,
    gap: 8,
  },
  supportBtn: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 6,
    paddingVertical: 8,
    borderRadius: 10,
    backgroundColor: c.bg,
  },
  supportDrawer: {
    gap: 10,
    paddingTop: 4,
  },
  reportItem: {
    backgroundColor: c.bottomSheet,
    padding: 10,
    borderRadius: 10,
    gap: 3,
  },
  ratingBox: {
    backgroundColor: c.bottomSheet,
    padding: 10,
    borderRadius: 10,
  },
  sosBtn: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 6,
    paddingVertical: 8,
    borderRadius: 10,
    backgroundColor: c.alertBg,
    borderWidth: 1,
    borderColor: "#F5C2BE",
  },
  reasonChip: {
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: c.border,
    backgroundColor: c.card,
  },
  reasonChipActive: {
    backgroundColor: c.primary,
    borderColor: c.ink,
  },
});
