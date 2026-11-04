import test from "node:test";
import assert from "node:assert/strict";
import { resolveEventMap } from "../src/lib/utils.js";

test("regular event coordinates build Google Maps embed and external link while keeping landmark note", () => {
  const result = resolveEventMap({
    location: "GOR Kadrie Oening",
    address: "Parkiran pintu barat dekat pos sekuriti",
    latitude: "-0.49030000",
    longitude: "117.15030000",
    route_map_url: "https://www.google.com/maps?q=-0.4903%2C117.1503",
  });

  assert.equal(
    result.embedUrl,
    "https://www.google.com/maps?q=-0.4903%2C117.1503&output=embed"
  );
  assert.equal(
    result.externalMapUrl,
    "https://www.google.com/maps?q=-0.4903%2C117.1503"
  );
  assert.equal(result.addressNote, "Parkiran pintu barat dekat pos sekuriti");
  assert.equal(result.coordinatesLabel, "-0.4903, 117.1503");
});

test("rejects spoofed non-Google Maps origins in route_map_url and legacy address", () => {
  const result = resolveEventMap({
    location: "Samarinda",
    address: "https://www.google.com.evil.test/maps/embed?pb=123",
    route_map_url: "https://maps.google.com.attacker.example/maps",
    latitude: null,
    longitude: null,
  });

  assert.equal(result.embedUrl, null);
  assert.equal(result.externalMapUrl, null);
  assert.equal(result.addressNote, null);
});

test("supports short Google Maps share link and legacy iframe embed fallback", () => {
  const shared = resolveEventMap({
    location: "Hutan Raya Tanah Merah",
    route_map_url: "https://maps.app.goo.gl/abc123",
    latitude: null,
    longitude: null,
  });

  assert.equal(shared.externalMapUrl, "https://maps.app.goo.gl/abc123");
  assert.equal(
    shared.embedUrl,
    "https://www.google.com/maps?q=Hutan%20Raya%20Tanah%20Merah&output=embed"
  );

  const legacy = resolveEventMap({
    location: "Lapangan Vorvo",
    address:
      '<iframe src="https://www.google.com/maps/embed?pb=!1m18" width="600"></iframe>',
  });

  assert.equal(legacy.embedUrl, "https://www.google.com/maps/embed?pb=!1m18");
  assert.equal(legacy.addressNote, null);
});

