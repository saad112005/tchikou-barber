// ========================================
// Fonction Vercel : /api/book
// 1. envoie la réservation au plugin WordPress
// 2. si c'est réservé, prévient le barbier sur son téléphone (appli gratuite ntfy)
// Variables Vercel : WP_URL (adresse du WordPress), NTFY_TOPIC (nom secret du canal ntfy)
// ========================================

const WP_URL = process.env.WP_URL || "http://tchikoubarber.atwebpages.com";

const propre = (v, max = 80) => String(v ?? "").replace(/[\r\n]+/g, " ").trim().slice(0, max);

module.exports = async (req, res) => {
  if (req.method !== "POST") {
    res.setHeader("Allow", "POST");
    return res.status(405).json({ message: "Méthode non autorisée." });
  }
  const b = req.body && typeof req.body === "object" ? req.body : {};
  const ip = String(req.headers["x-forwarded-for"] || "").split(",")[0].trim();

  // 1. Réservation dans WordPress (le plugin vérifie tout : créneau libre, numéro, limites anti-abus)
  let statut = 502;
  let reponse = { message: "Service momentanément indisponible." };
  try {
    const r = await fetch(`${WP_URL}/?rest_route=/tb/v1/book`, {
      method: "POST",
      headers: { "Content-Type": "application/json", ...(ip ? { "X-Forwarded-For": ip } : {}) },
      body: JSON.stringify({
        service: b.service,
        date: b.date,
        time: b.time,
        name: b.name,
        phone: b.phone,
        website: b.website,
      }),
      signal: AbortSignal.timeout(15000),
    });
    statut = r.status;
    reponse = await r.json().catch(() => ({ message: "Réponse invalide du serveur." }));
  } catch (e) {
    console.error("WordPress injoignable :", e.message);
  }

  // 2. Notification au barbier (seulement pour une vraie réservation, pas le piège anti-robot)
  if (statut >= 200 && statut < 300 && !propre(b.website) && process.env.NTFY_TOPIC) {
    const texte =
      `${propre(b.name, 60)} · ${propre(b.serviceName)}\n` +
      `${propre(b.date, 10)} à ${propre(b.time, 5)}\n` +
      `Tél : ${propre(b.phone, 20)}`;
    try {
      await fetch(`https://ntfy.sh/${encodeURIComponent(process.env.NTFY_TOPIC)}`, {
        method: "POST",
        headers: {
          Title: "Nouveau rendez-vous - Tchikou Barber",
          Tags: "scissors",
          Priority: "high",
          Click: `${WP_URL}/wp-admin/admin.php?page=tb-bookings`,
        },
        body: texte,
        signal: AbortSignal.timeout(5000),
      });
    } catch (e) {
      console.error("Notification non envoyée :", e.message);
    }
  }

  res.status(statut).json(reponse);
};
