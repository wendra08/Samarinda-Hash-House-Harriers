/* eslint-disable @next/next/no-img-element */
"use client";

import useSearchMembers from "@/src/hooks/useSearchMembers";
import InputType from "@/src/components/Inputs";
import SelectInput from "@/src/components/SelectInput";
import MemberRewards from "@/src/components/MemberRewards";
import Container from "@/src/components/Container";
import ImageUpload from "@/src/components/ImageUpload";
import { RevealSection } from "@/src/components/RevealSection";
import { useState, useEffect, useSyncExternalStore } from "react";

const subscribeMounted = () => () => {};
const getMountedSnapshot = () => true;
const getMountedServerSnapshot = () => false;
import { profileService } from "@/src/services/profileService";
import { eventService } from "@/src/services/eventService";
import { membershipService } from "@/src/services/membershipService";
import Link from "next/link";
import Swal from "sweetalert2";
import { dateConverted, formatRupiah } from "@/src/lib/utils";
import BatikOverlay from "@/src/components/BatikOverlay";
import { useAuth } from "@/src/contexts/AuthContext";
import { EyeIcon, EyeSlashIcon } from "@heroicons/react/24/outline";
import { PencilIcon } from "@heroicons/react/24/outline";
import QRCode from 'qrcode';
import { StarIcon } from "@heroicons/react/24/solid";

const genderOptions = [
  { value: "male", label: "Laki-laki" },
  { value: "female", label: "Perempuan" },
];

const bloodTypeOptions = [
  { value: "A", label: "A" },
  { value: "B", label: "B" },
  { value: "AB", label: "AB" },
  { value: "O", label: "O" },
];

const jerseySizeOptions = [
  { value: "XS", label: "XS" },
  { value: "S", label: "S" },
  { value: "M", label: "M" },
  { value: "L", label: "L" },
  { value: "XL", label: "XL" },
  { value: "XXL", label: "XXL" },
];

export default function DetailMember() {
  const { user, logout, isLoggedIn, loading: authLoading } = useAuth();
  const isMounted = useSyncExternalStore(subscribeMounted, getMountedSnapshot, getMountedServerSnapshot);
  const {
    loading,
    searchId,
    setSearchId,
    password,
    handlePasswordChange,
    handleSearch,
    handleChange,
    userData,
    setUserData,
  } = useSearchMembers();

  const [showPassword, setShowPassword] = useState(false);
  const [showEditForm, setShowEditForm] = useState(false);
  const [submitLoading, setSubmitLoading] = useState(false);
  const [avatar, setAvatar] = useState(null);
  const [isMember, setIsMember] = useState(() => user?.membership_type === "tahunan" || user?.membership_type === "setengah_tahun");
  const [myEvents, setMyEvents] = useState([]);
  const [walletData, setWalletData] = useState(null);

  // State untuk QR Code Member
  const [memberQRCode, setMemberQRCode] = useState(null);
  const [qrLoading, setQrLoading] = useState(false);

  // 🔥 State untuk Poin

  const [formData, setFormData] = useState(() => ({
    name: user?.name ?? "",
    phone: user?.phone ?? "",
    gender: user?.gender ?? "",
    birthdate: user?.date_of_birth ?? "",
    blood_type: user?.blood_type ?? "",
    address: user?.address ?? "",
    emergency_contact: user?.emergency_contact ?? "",
    emergency_phone: user?.emergency_phone ?? "",
    membership_type: user?.membership_type ?? "",
    medical_conditions: user?.medical_conditions ?? "",
    jersey_size: user?.jersey_size ?? "",
  }));



  // Generate QR Code Member (HashID|Nama)
  useEffect(() => {
    const generateMemberQR = async () => {
      if (!userData) return;

      const hashId = userData.hash_id || userData.id || "";
      const name = userData.name || "";

      if (!hashId || !name) return;

      const qrContent = `${hashId}|${name}`;

      setQrLoading(true);
      try {
        const qrDataUrl = await QRCode.toDataURL(qrContent, {
          width: 200,
          margin: 2,
          color: {
            dark: '#000000',
            light: '#ffffff',
          }
        });
        setMemberQRCode(qrDataUrl);
      } catch (err) {
        console.error("Gagal generate QR Member:", err);
      } finally {
        setQrLoading(false);
      }
    };

    generateMemberQR();
  }, [userData]);

  // Download QR Member
  const handleDownloadMemberQR = () => {
    if (!memberQRCode) return;

    const hashId = userData?.hash_id || userData?.id || "member";
    const link = document.createElement("a");
    link.href = memberQRCode;
    link.download = `qr-${hashId}.png`;
    link.click();
  };

  // 🔥 Fetch Point Data

  // AUTO UPDATE DATA DARI AUTHCONTEXT
  useEffect(() => {
    if (user) {
      setUserData(user);
      // eslint-disable-next-line react-hooks/set-state-in-effect
      setFormData({
        name: user.name ?? "",
        email: user.email ?? "",
        phone: user.phone ?? "",
        gender: user.gender ?? "",
        date_of_birth: user.date_of_birth ?? "",
        membership_type: user.membership_type ?? "",
        address: user.address ?? "",
        blood_type: user.blood_type ?? "",
        jersey_size: user.jersey_size ?? "",
        emergency_contact: user.emergency_contact ?? "",
        emergency_phone: user.emergency_phone ?? "",
        medical_conditions: user.medical_conditions ?? "",
        identity_number: user.identity_number ?? "",
      });
      const status = user?.membership_type || "";
      setIsMember(status !== "none");
    }
  }, [user, setUserData]);

  // AMBIL DATA LENGKAP DARI PROFILE API (untuk refresh)
  useEffect(() => {
    const fetchProfile = async () => {
      if (!isLoggedIn || !user) return;

      try {
        const profileRes = await profileService.getProfile();
        const profileData = profileRes.data.data;
        const participant = profileData.participant || {};
        const userDataFromApi = profileData.user || {};

        const fullUser = {
          ...userDataFromApi,
          participant_id: participant.id,
          phone: participant.phone,
          gender: participant.gender,
          date_of_birth: participant.date_of_birth,
          address: participant.address,
          blood_type: participant.blood_type,
          jersey_size: participant.jersey_size,
          emergency_contact: participant.emergency_contact,
          emergency_phone: participant.emergency_phone,
          medical_conditions: participant.medical_conditions,
          membership_type: participant.membership_type,
        wallet_balance: participant.wallet_balance || 0,
          membership_start_date: participant.membership_start_date,
          membership_end_date: participant.membership_end_date,
          is_active: participant.is_active,
          hash_id: participant.hash_id,
          avatar: participant.avatar || userDataFromApi.avatar,
          username: userDataFromApi.username || user.username,
        };
        setUserData(fullUser);
        localStorage.setItem("user", JSON.stringify(fullUser));

        setFormData({
          name: fullUser.name ?? "",
          email: fullUser.email ?? "",
          phone: fullUser.phone ?? "",
          gender: fullUser.gender ?? "",
          date_of_birth: fullUser.date_of_birth ?? "",
          membership_type: fullUser.membership_type ?? "",
          address: fullUser.address ?? "",
          blood_type: fullUser.blood_type ?? "",
          jersey_size: fullUser.jersey_size ?? "",
          emergency_contact: fullUser.emergency_contact ?? "",
          emergency_phone: fullUser.emergency_phone ?? "",
          medical_conditions: fullUser.medical_conditions ?? "",
          identity_number: fullUser.identity_number ?? "",
        });

        const status = fullUser?.membership_type || "";
        setIsMember(status !== "none");

        // 🔥 Fetch poin setelah data user siap

      } catch (err) {
        console.error("❌ [Profile] Error fetching profile:", err);
      }
    };

    fetchProfile();
  }, [isLoggedIn, user]);

  // Ambil Riwayat Event & Data E-Wallet
  useEffect(() => {
    if (userData) {
      eventService
        .getMyEvents()
        .then((res) => setMyEvents(res.data.data))
        .catch(() => {});

      membershipService
        .getWallet()
        .then((res) => setWalletData(res.data?.data || null))
        .catch(() => {});
    }
  }, [userData]);

  function handleFormChange(e) {
    setFormData((prev) => ({
      ...prev,
      [e.target.name]: e.target.value,
    }));
  }

  // ============ UPDATE PROFILE ============
  async function handleUpdateProfile(e) {
    e.preventDefault();
    setSubmitLoading(true);
    try {
      const payload = {};
      if (formData.name) payload.name = formData.name;
      if (formData.email) payload.email = formData.email;
      if (formData.phone) payload.phone = formData.phone;
      if (formData.gender) payload.gender = formData.gender;
      if (formData.address) payload.address = formData.address;
      if (formData.jersey_size) payload.jersey_size = formData.jersey_size;
      if (formData.birthdate || formData.date_of_birth)
        payload.date_of_birth = formData.date_of_birth || formData.birthdate;
      if (formData.blood_type) payload.blood_type = formData.blood_type;
      if (formData.emergency_contact)
        payload.emergency_contact = formData.emergency_contact;
      if (formData.emergency_phone)
        payload.emergency_phone = formData.emergency_phone;
      if (formData.medical_conditions)
        payload.medical_conditions = formData.medical_conditions;
      if (formData.identity_number)
        payload.identity_number = formData.identity_number;

      await profileService.update(payload);

      if (avatar) {
        const avatarForm = new FormData();
        avatarForm.append("avatar", avatar);
        await profileService.uploadPhoto(avatarForm);
      }

      // Refresh data setelah update
      const profileRes = await profileService.getProfile();
      const profileData = profileRes.data.data;
      const participant = profileData.participant || {};
      const userDataFromApi = profileData.user || {};

      const fullUser = {
        ...userDataFromApi,
        participant_id: participant.id,
        phone: participant.phone,
        gender: participant.gender,
        date_of_birth: participant.date_of_birth,
        address: participant.address,
        blood_type: participant.blood_type,
        jersey_size: participant.jersey_size,
        emergency_contact: participant.emergency_contact,
        emergency_phone: participant.emergency_phone,
        medical_conditions: participant.medical_conditions,
        membership_type: participant.membership_type,
        wallet_balance: participant.wallet_balance || 0,
        membership_start_date: participant.membership_start_date,
        membership_end_date: participant.membership_end_date,
        is_active: participant.is_active,
        hash_id: participant.hash_id,
        avatar: participant.avatar || userDataFromApi.avatar,
      };

      setUserData(fullUser);
      localStorage.setItem("user", JSON.stringify(fullUser));
      window.dispatchEvent(
        new CustomEvent("user-updated", {
          detail: { user: fullUser },
        }),
      );

      // Refresh poin setelah update


      Swal.fire({
        icon: "success",
        title: "Profil Berhasil Diupdate!",
        text: "Data kamu sudah tersimpan.",
        timer: 2000,
        showConfirmButton: false,
      });
      setShowEditForm(false);
      setAvatar(null);
    } catch (err) {
      const message =
        err.response?.data?.message || "Terjadi kesalahan, coba lagi.";
      const errors = err.response?.data?.errors;
      Swal.fire({
        icon: "error",
        title: "Gagal Update!",
        text: errors ? Object.values(errors).flat().join(", ") : message,
      });
    } finally {
      setSubmitLoading(false);
    }
  }

  const handleLogout = async () => {
    const result = await Swal.fire({
      title: "Yakin mau logout?",
      text: "Kamu akan keluar dari sesi ini.",
      icon: "question",
      showCancelButton: true,
      confirmButtonColor: "#d33",
      cancelButtonColor: "#3085d6",
      confirmButtonText: "Ya, Logout!",
      cancelButtonText: "Batal",
    });

    if (result.isConfirmed) {
      logout();
      setSearchId("");
      setUserData(null);
      setShowEditForm(false);
      setFormData({
        name: "",
        email: "",
        phone: "",
        gender: "",
        date_of_birth: "",
        blood_type: "",
        emergency_contact: "",
        emergency_phone: "",
        medical_conditions: "",
        identity_number: "",
      });
      setMyEvents([]);

      Swal.fire({
        icon: "success",
        title: "Logout Berhasil!",
        text: "Sampai jumpa lagi!",
      });
    }
  };

  // Cek apakah user sudah login
  const isUserLoggedIn = isLoggedIn || userData;

  // Ambil data dari userData
  const profileAvatar = userData?.avatar || "";
  const name = userData?.name || user?.name || "";
  const username = userData?.username || user?.username || "";
  const hashId = userData?.hash_id || "";

  // Helper untuk label tipe transaksi poin
  const getPointTypeLabel = (type) => {
    const labels = {
      EARN: "Poin Diberikan",
      REDEEM: "Penukaran Poin",
      REVERSAL: "Pengembalian Poin",
      ADJUSTMENT: "Penyesuaian Admin",
    };
    return labels[type] || type;
  };

  const getPointTypeColor = (type) => {
    const colors = {
      EARN: "text-green-600 bg-green-50",
      REDEEM: "text-red-600 bg-red-50",
      REVERSAL: "text-blue-600 bg-blue-50",
      ADJUSTMENT: "text-yellow-600 bg-yellow-50",
    };
    return colors[type] || "text-gray-600 bg-gray-50";
  };

  const walletEvents = (walletData?.event_histories || []).filter(
    (ev) => (ev.wallet_deducted || 0) > 0
  ).length > 0
    ? (walletData?.event_histories || []).filter((ev) => (ev.wallet_deducted || 0) > 0)
    : (myEvents || [])
        .filter((ev) => (ev.order?.wallet_deducted || 0) > 0)
        .map((ev) => ({
          id: ev.order?.id,
          event_id: ev.id,
          event_title: ev.title,
          event_date: ev.start_date,
          base_price: ev.price || 0,
          discount_amount: ev.order?.discount_amount || 0,
          wallet_deducted: ev.order?.wallet_deducted || 0,
          cash_paid: ev.order?.amount || 0,
          payment_status: ev.order?.status,
        }));

  const totalWalletUsed = walletData?.total_used ?? walletEvents.reduce((acc, curr) => acc + (curr.wallet_deducted || 0), 0);

  return (
    <Container className="flex flex-col w-full">
      <div className="relative bg-linear-to-br from-primary-light via-primary-light-active to-primary-light">
        <BatikOverlay />
        <div className="gap-y-8 px-4 md:px-0 max-w-306 mx-auto min-h-screen">
          {/* ====== Cek Login Status ====== */}
          {!isMounted || (authLoading && !isUserLoggedIn) ? (
            <div className="flex flex-col items-center justify-center min-h-[calc(100vh-160px)] pt-32">
              <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-secondary-bg mb-4"></div>
              <p className="text-neutral-dark font-medium">Memuat data profil...</p>
            </div>
          ) : isUserLoggedIn ? (
            <RevealSection direction="up">
              <div className="flex flex-col items-center justify-center mt-24 mb-8">
                <div className="bg-primary-light p-8 rounded-lg shadow-lg text-center w-full border-2 border-neutral-normal">
                  {/* 2 KOLOM: Kiri (Avatar & Info) | Kanan (QR Code) */}
                  <div className="grid grid-cols-1 md:grid-cols-2 gap-6 items-center">
                    {/* Kolom Kiri - Avatar & Info */}
                    <div className="flex flex-col items-center">
                      <div className="flex flex-col items-center gap-4">
                        <h1 className="text-4xl font-bold font-young text-primary-darker">
                          Selamat Datang!
                        </h1>
                        <div className="w-32 h-32 rounded-full bg-secondary-bg flex items-center justify-center overflow-hidden border-4 border-secondary-bg">
                          {profileAvatar ? (
                            <img
                              src={profileAvatar}
                              alt={name}
                              className="object-cover w-full h-full"
                              onError={(e) => {
                                e.target.style.display = "none";
                                e.target.parentElement.innerHTML = `
                                  <span class="text-white font-bold text-4xl">
                                    ${name ? name.charAt(0).toUpperCase() : "?"}
                                  </span>
                                `;
                              }}
                            />
                          ) : (
                            <span className="text-white font-bold text-4xl">
                              {name ? name.charAt(0).toUpperCase() : "?"}
                            </span>
                          )}
                        </div>
                      </div>
                      <p className="text-2xl font-semibold text-secondary-bg mt-4">
                        {name}
                      </p>
                      {username && (
                        <p className="text-sm text-gray-500 mt-1">@{username}</p>
                      )}
                      <p className="text-gray-600 mt-2">
                        {userData?.email || user?.email}
                      </p>
                      {hashId && (
                        <p className="text-sm font-mono text-gray-400 mt-1">
                          Hash ID: {hashId}
                        </p>
                      )}
                      <div className="mt-6 flex gap-4 justify-center">
                        <button
                          onClick={handleLogout}
                          className="cursor-pointer px-8 py-3 border-red-500 hover:bg-red-600/10 active:bg-red-700/10 text-red-600 font-bold border-2 rounded-md transition-all"
                        >
                          Logout
                        </button>
                      </div>
                    </div>

                    {/* Kolom Kanan - QR Code Member */}
                    <div className="flex flex-col items-center justify-center border-l-0 md:border-l-2 border-neutral-normal/30 pl-0 md:pl-6">
                      <div className="text-center">
                        <h3 className="text-lg font-bold text-neutral-dark mb-2">
                          QR Code Member
                        </h3>
                        {qrLoading ? (
                          <div className="w-48 h-48 flex items-center justify-center bg-gray-100 rounded-lg">
                            <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-primary"></div>
                          </div>
                        ) : memberQRCode ? (
                          <div className="flex flex-col items-center gap-3">
                            <img
                              src={memberQRCode}
                              alt="QR Code Member"
                              className="w-48 h-48 rounded-lg border-2 border-neutral-normal p-2 bg-white"
                            />
                            <div className="text-xs text-neutral-dark">
                              {hashId} | {name}
                            </div>
                            <button
                              onClick={handleDownloadMemberQR}
                              className="px-4 py-2 bg-secondary-bg hover:bg-secondary-bg-hover text-white font-medium rounded-md transition-colors text-sm"
                            >
                              Download QR
                            </button>
                          </div>
                        ) : (
                          <div className="text-sm text-neutral-dark">
                            Data tidak lengkap
                          </div>
                        )}
                        <p className="text-xs text-neutral-dark mt-2">
                          Scan QR ini untuk absensi member
                        </p>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </RevealSection>
          ) : (
            <RevealSection direction="up">
              <div className="flex flex-col items-center justify-center w-full min-h-[calc(100vh-160px)] pt-32 pb-16 px-4">
                <div className="w-full max-w-md bg-primary-light border-2 border-neutral-normal rounded-lg shadow-lg p-8 sm:p-10 transition-all">
                  <div className="text-center mb-6">
                    <h1 className="text-3xl font-bold font-young text-primary-darker">
                      Login Akun
                    </h1>
                    <p className="text-sm text-neutral-dark mt-2">
                      Masuk dengan username dan password akun Anda
                    </p>
                  </div>

                  <form
                    onSubmit={(e) => {
                      e.preventDefault();
                      handleSearch(e);
                    }}
                    onKeyDown={(e) => {
                      if (e.key === "Enter") {
                        e.preventDefault();
                        handleSearch(e);
                      }
                    }}
                    className="flex flex-col gap-4"
                  >
                    <div className="flex flex-col gap-1.5">
                      <label htmlFor="username" className="font-semibold text-sm text-neutral-dark">
                        Username <span className="text-red-500">*</span>
                      </label>
                      <input
                        id="username"
                        name="username"
                        type="text"
                        required
                        autoFocus
                        value={searchId}
                        onChange={handleChange}
                        placeholder="Masukkan username"
                        className="p-3 bg-white border-2 border-neutral-normal rounded-md text-neutral-dark focus:border-secondary-bg focus:outline-none transition w-full"
                      />
                    </div>

                    <div className="flex flex-col gap-1.5">
                      <div className="flex items-center justify-between">
                        <label htmlFor="password" className="font-semibold text-sm text-neutral-dark">
                          Password <span className="text-red-500">*</span>
                        </label>
                        <Link
                          href="/auth/forgot-password"
                          className="text-xs font-bold text-secondary-bg hover:underline"
                        >
                          Lupa Password?
                        </Link>
                      </div>
                      <div className="relative w-full">
                        <input
                          id="password"
                          name="password"
                          type={showPassword ? "text" : "password"}
                          required
                          value={password}
                          onChange={handlePasswordChange}
                          placeholder="••••••••"
                          className="p-3 pr-11 bg-white border-2 border-neutral-normal rounded-md text-neutral-dark focus:border-secondary-bg focus:outline-none transition w-full"
                        />
                        <button
                          type="button"
                          onClick={() => setShowPassword(!showPassword)}
                          className="absolute right-3 top-1/2 -translate-y-1/2 text-neutral-normal hover:text-neutral-dark focus:outline-none cursor-pointer"
                          aria-label="Toggle password"
                        >
                          {showPassword ? (
                            <EyeSlashIcon className="w-5 h-5" />
                          ) : (
                            <EyeIcon className="w-5 h-5" />
                          )}
                        </button>
                      </div>
                    </div>

                    <button
                      type="submit"
                      disabled={loading}
                      className="mt-2 w-full flex justify-center items-center py-3.5 px-6 rounded-md bg-secondary-bg hover:bg-secondary-bg-hover active:bg-secondary-bg-active text-white font-young font-bold text-xl cursor-pointer shadow-md transition-all disabled:opacity-60 disabled:cursor-not-allowed"
                    >
                      {loading ? "Memproses..." : "Login"}
                    </button>
                  </form>

                  <div className="mt-6 pt-5 border-t-2 border-neutral-normal text-center">
                    <p className="text-sm text-neutral-dark">
                      Belum punya akun?{" "}
                      <Link
                        href="/members/register"
                        className="font-bold text-secondary-bg underline hover:text-secondary-bg-hover ml-1"
                      >
                        Daftar Akun di sini
                      </Link>
                    </p>
                  </div>
                </div>
              </div>
            </RevealSection>
          )}

          {/* ====== POIN & TIER MEMBERSHIP ====== */}
          {isMounted && isLoggedIn && user?.role === "participant" && (
            <RevealSection direction="up">
              <MemberRewards />
            </RevealSection>
          )}

          {/* ====== DATA MEMBER ====== */}
          {isMounted && userData && (
            <RevealSection direction="up">
              <div className="flex flex-col gap-4 bg-card-bg p-8 border-2 bg-primary-light border-neutral-normal rounded-md my-4">
                <h2 className="text-3xl font-bold font-young text-neutral-normal">
                  Data Member
                </h2>
                <hr className="border-t-2 border-neutral-normal" />

                <div className="grid grid-cols-1 md:grid-cols-2 gap-4 text-lg">
                  <div>
                    <span className="font-semibold">Username: </span>
                    <span className="font-mono font-bold text-secondary-bg">
                      @{userData.username || "-"}
                    </span>
                  </div>
                  <div>
                    <span className="font-semibold">Status: </span>
                    <span className="font-mono">
                      {userData.is_active === true ? "Aktif" : "Non Aktif"}
                    </span>
                  </div>
                  <div>
                    <span className="font-semibold">Nama: </span>
                    <span>{userData.name}</span>
                  </div>
                  <div>
                    <span className="font-semibold">Email: </span>
                    <span>{userData.email}</span>
                  </div>
                  <div>
                    <span className="font-semibold">Tipe: </span>
                    <span
                      className={`font-bold ${userData.membership_type === "none" ? "text-tertiary-bg" : "text-secondary-dark"}`}
                    >
                      {userData.membership_type === "none"
                        ? "Non Member"
                        : "Member"}
                    </span>
                  </div>
                  <div>
                    <span className="font-semibold">Hash ID: </span>
                    <span className="font-mono">{userData.hash_id || "-"}</span>
                  </div>
                  {isMember ? (
                    <>
                      <div>
                        <span className="font-semibold">
                          Membership mulai dari :{" "}
                        </span>
                        <span className="font-bold text-secondary-bg">
                          {dateConverted(userData.membership_start_date)}
                        </span>
                      </div>
                      <div>
                        <span className="font-semibold">
                          Membership berakhir pada :{" "}
                        </span>
                        <span className="font-bold text-red-500">
                          {dateConverted(userData.membership_end_date)}
                        </span>
                      </div>
                      <div className="md:col-span-2 pt-2 border-t border-neutral-light flex items-center justify-between">
                        <span className="font-semibold text-neutral-dark">
                          Saldo E-Wallet Membership:
                        </span>
                        <span className="font-bold text-base text-secondary-dark">
                          Rp {formatRupiah(userData.wallet_balance || 0)}
                        </span>
                      </div>
                    </>
                  ) : (
                    <div className="md:col-span-2">
                      <span className="font-semi-bold">
                        Anda bukan Member, jika ingin berlangganan
                        silahkan klik link{" "}
                        <Link
                          className="font-bold text-red-500"
                          href="/membership"
                        >
                          disini
                        </Link>
                      </span>
                    </div>
                  )}
                </div>

                {!showEditForm && (
                  <div className="flex items-center">
                    <button
                      onClick={() => setShowEditForm(true)}
                      className="cursor-pointer flex justify-center items-center rounded-md bg-secondary-bg hover:bg-secondary-bg-hover active:bg-secondary-bg-active h-16 font-bold text-lg text-white mt-4 md:text-2xl font-young w-1/2 md:w-1/4"
                    >
                      <PencilIcon className="m-2" width={24} height={24} /> Edit
                      Profil
                    </button>
                  </div>
                )}
              </div>
            </RevealSection>
          )}

          {/* ====== RIWAYAT PENGGUNAAN SALDO E-WALLET ====== */}
          {isMounted && userData && isMember && (
            <RevealSection direction="up">
              <div className="flex flex-col gap-4 bg-primary-light border-2 border-neutral-normal p-6 md:p-8 my-4 rounded-xl shadow-sm">
                <div className="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 border-b-2 border-neutral-normal pb-4">
                  <div>
                    <h2 className="text-2xl md:text-3xl font-bold font-young text-neutral-normal flex items-center gap-2">
                      <span>💳</span> Riwayat Penggunaan E-Wallet
                    </h2>
                    <p className="text-xs md:text-sm text-neutral-dark mt-1">
                      Event yang Anda ikuti menggunakan saldo e-wallet membership
                    </p>
                  </div>
                  <div className="bg-white px-4 py-2.5 rounded-lg border border-neutral-light flex items-center gap-4 self-stretch md:self-auto justify-between shadow-xs">
                    <div>
                      <div className="text-[10px] font-bold text-neutral-dark uppercase tracking-wider">Sisa Saldo E-Wallet</div>
                      <div className="text-xl font-extrabold text-secondary-dark">
                        Rp {formatRupiah(walletData?.wallet_balance ?? userData.wallet_balance ?? 0)}
                      </div>
                    </div>
                    <div className="border-l border-neutral-light pl-3">
                      <div className="text-[10px] font-bold text-neutral-dark uppercase tracking-wider">Total Terpakai</div>
                      <div className="text-sm font-bold text-emerald-700">
                        Rp {formatRupiah(totalWalletUsed)}
                      </div>
                    </div>
                  </div>
                </div>

                {walletEvents.length > 0 ? (
                  <div className="divide-y divide-neutral-light/70">
                    {walletEvents.map((item, idx) => (
                      <div key={idx} className="py-4 flex flex-col md:flex-row justify-between items-start md:items-center gap-3">
                        <div className="flex flex-col gap-1">
                          <div className="font-bold text-lg text-neutral-normal flex items-center gap-2">
                            <span>{item.event_title || item.title}</span>
                            <span className="text-[11px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800">
                              Terpotong E-Wallet
                            </span>
                          </div>
                          <div className="text-xs text-neutral-dark flex flex-wrap gap-x-4 gap-y-1">
                            <span>📅 {dateConverted(item.event_date || item.start_date)}</span>
                            <span>💵 Harga Normal: Rp {formatRupiah(item.base_price || item.price || 0)}</span>
                            {item.discount_amount > 0 && (
                              <span className="text-emerald-700 font-semibold">
                                🏷️ Diskon: Rp {formatRupiah(item.discount_amount)}
                              </span>
                            )}
                          </div>
                        </div>

                        <div className="flex flex-row md:flex-col items-center md:items-end justify-between w-full md:w-auto gap-2">
                          <div className="text-right">
                            <div className="text-base font-extrabold text-emerald-700">
                              - Rp {formatRupiah(item.wallet_deducted)}
                            </div>
                            <div className="text-[11px] text-neutral-dark">
                              {item.cash_paid > 0
                                ? `+ Rp ${formatRupiah(item.cash_paid)} Tunai`
                                : "100% Ditutup E-Wallet"}
                            </div>
                          </div>

                          <span className="text-xs font-bold px-2.5 py-1 rounded-md bg-secondary-bg text-white">
                            Lunas
                          </span>
                        </div>
                      </div>
                    ))}
                  </div>
                ) : (
                  <div className="text-center py-6 px-4 bg-white/70 rounded-lg border border-dashed border-neutral-light">
                    <p className="text-base font-bold text-neutral-normal">Belum Ada Penggunaan Saldo E-Wallet</p>
                    <p className="text-xs md:text-sm text-neutral-dark mt-1 max-w-md mx-auto">
                      Saldo e-wallet membership Anda sebesar <strong>Rp {formatRupiah(userData.wallet_balance || 0)}</strong> masih utuh dan akan otomatis memotong biaya pendaftaran saat mendaftar event mingguan SH3 berikutnya.
                    </p>
                  </div>
                )}
              </div>
            </RevealSection>
          )}

          {/* ====== RIWAYAT EVENT ====== */}


          {isMounted && userData && myEvents.length > 0 && (
            <RevealSection direction="up">
              <div className="flex flex-col gap-4 bg-primary-light border-2 border-neutral-normal p-8 my-4 rounded-md">
                <h2 className="text-3xl font-bold font-young text-neutral-normal">
                  Riwayat Event
                </h2>
                <hr className="border-t-2 border-neutral-normal" />
                <div className="flex flex-col gap-4">
                  {myEvents.map((event, i) => (
                    <div
                      key={i}
                      className="flex flex-col md:flex-row justify-between items-start md:items-center border-b border-neutral-normal pb-4 gap-2"
                    >
                      <div className="flex flex-col gap-1">
                        <div className="font-bold text-lg text-neutral-normal">
                          {event.title}
                        </div>
                        <div className="text-sm text-neutral-dark">
                          {event.location}
                        </div>
                        {event.order?.wallet_deducted > 0 && (
                          <div className="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-800 bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 rounded-md mt-1 w-fit">
                            <span>💳 Terpotong E-Wallet: Rp {formatRupiah(event.order.wallet_deducted)}</span>
                            {event.order.discount_amount > 0 && (
                              <span className="text-emerald-600 font-normal">
                                (Hemat Rp {formatRupiah(event.order.discount_amount)})
                              </span>
                            )}
                          </div>
                        )}
                      </div>
                      <div className="flex flex-col items-end gap-1">
                        <span
                          className={`text-sm font-bold px-3 py-1 rounded-md ${
                            event.order?.status === "paid" ||
                            event.order?.status === "confirmed"
                              ? "bg-secondary-bg text-white"
                              : event.order?.status === "free"
                                ? "bg-secondary-bg text-white"
                                : event.order?.status === "pending"
                                  ? "bg-primary-normal text-white"
                                  : event.order?.status === "cancelled" ||
                                      event.order?.status === "rejected"
                                    ? "bg-red-500 text-white"
                                    : "bg-neutral-bg text-white"
                          }`}
                        >
                          {event.order?.status === "paid" ||
                          event.order?.status === "confirmed"
                            ? "Lunas"
                            : event.order?.status === "free"
                              ? "Gratis"
                              : event.order?.status === "pending"
                                ? "Menunggu"
                                : event.order?.status === "cancelled"
                                  ? "Dibatalkan"
                                  : event.order?.status === "rejected"
                                    ? "Ditolak"
                                    : event.order?.status || "-"}
                        </span>

                        <Link
                          href={
                            event.status === "publish" ||
                            event.status === "ongoing"
                              ? `/events/upcoming?id=${event.id}`
                              : `/events/finished?id=${event.id}`
                          }
                          className={`text-white text-center px-5 py-2.5 font-medium transition-colors font-young shadow-md rounded-md
                            ${event.status === "publish" || event.status === "ongoing" ? "bg-primary-bg hover:bg-primary-bg-hover active:bg-primary-bg-active" : "bg-emerald-600 hover:bg-emerald-500 active:bg-emerald-400"}`}
                        >
                          Detail
                        </Link>
                        <div className="text-xs font-mono text-neutral-dark">
                          {event.order?.invoice_number}
                        </div>
                      </div>
                    </div>
                  ))}
                </div>
              </div>
            </RevealSection>
          )}

          {/* ====== FORM EDIT PROFILE ====== */}
          {isMounted && userData && showEditForm && (
            <RevealSection direction="up">
              <div className="flex flex-col gap-4 bg-card-bg p-8 border-2 border-neutral-normal bg-primary-light rounded-md my-4">
                <div className="flex justify-between items-center">
                  <h2 className="text-3xl font-bold font-young text-neutral-normal">
                    Edit Profil
                  </h2>
                  <button
                    onClick={() => setShowEditForm(false)}
                    className="cursor-pointer font-medium px-8 py-2 rounded-md bg-transparent border-2 border-neutral-normal hover:border-transparent hover:bg-neutral-normal-active hover:text-white transition-all"
                  >
                    Batal
                  </button>
                </div>
                <hr className="border-t-2 border-neutral-normal" />

                {/* Tampilkan avatar saat ini */}
                {userData.avatar && (
                  <div className="flex flex-col items-center gap-2">
                    <label className="text-lg font-medium">
                      Avatar Saat Ini
                    </label>
                    <img
                      src={userData.avatar}
                      alt="Avatar"
                      className="w-32 h-32 rounded-full object-cover border-2 border-gray-300"
                    />
                  </div>
                )}

                <form
                  onSubmit={handleUpdateProfile}
                  className="flex flex-col gap-4"
                >
                  <h3 className="text-xl font-bold font-young">Data Diri</h3>

                  <InputType
                    label="Nama Lengkap"
                    id="name"
                    type="text"
                    name="name"
                    placeholder="John Doe"
                    className="flex flex-col gap-2"
                    value={formData.name}
                    onChange={handleFormChange}
                  />
                  <InputType
                    label="Email"
                    id="email"
                    type="email"
                    name="email"
                    className="flex flex-col gap-2"
                    value={formData.email}
                    onChange={handleFormChange}
                  />
                  <InputType
                    label="Nomor Telepon/WA"
                    id="phone"
                    type="text"
                    name="phone"
                    placeholder="08123456789"
                    className="flex flex-col gap-2"
                    value={formData.phone}
                    onChange={handleFormChange}
                  />
                  <InputType
                    label="Alamat"
                    id="address"
                    type="text"
                    name="address"
                    placeholder="Jalan ..."
                    className="flex flex-col gap-2"
                    value={formData.address}
                    onChange={handleFormChange}
                  />
                  <SelectInput
                    id="gender"
                    name="gender"
                    label="Gender"
                    options={genderOptions}
                    value={formData.gender}
                    placehold="Pilih Gender..."
                    onChange={(e) =>
                      setFormData((prev) => ({
                        ...prev,
                        gender: e.target.value,
                      }))
                    }
                  />
                  <SelectInput
                    id="jersey_size"
                    name="jersey_size"
                    label="Jersey Size"
                    options={jerseySizeOptions}
                    value={formData.jersey_size}
                    placehold="Pilih Ukuran Jersey..."
                    onChange={(e) =>
                      setFormData((prev) => ({
                        ...prev,
                        jersey_size: e.target.value,
                      }))
                    }
                  />
                  <InputType
                    label="Tanggal Lahir"
                    id="birthdate"
                    type="date"
                    name="birthdate"
                    className="flex flex-col gap-2"
                    value={formData.birthdate}
                    onChange={handleFormChange}
                  />
                  <SelectInput
                    id="blood_type"
                    name="blood_type"
                    label="Golongan Darah"
                    options={bloodTypeOptions}
                    value={formData.blood_type}
                    placehold="Pilih Golongan Darah..."
                    onChange={(e) =>
                      setFormData((prev) => ({
                        ...prev,
                        blood_type: e.target.value,
                      }))
                    }
                  />

                  <hr className="border-t-2 border-neutral-normal" />
                  <h3 className="text-xl font-bold font-young">
                    Kontak Darurat
                  </h3>

                  <InputType
                    label="Nama Kontak Darurat"
                    id="emergency_contact"
                    type="text"
                    name="emergency_contact"
                    placeholder="Nama keluarga/teman"
                    className="flex flex-col gap-2"
                    value={formData.emergency_contact}
                    onChange={handleFormChange}
                  />
                  <InputType
                    label="Nomor Kontak Darurat"
                    id="emergency_phone"
                    type="text"
                    name="emergency_phone"
                    placeholder="08123456789"
                    className="flex flex-col gap-2"
                    value={formData.emergency_phone}
                    onChange={handleFormChange}
                  />

                  <hr className="border-t-2 border-neutral-normal" />
                  <h3 className="text-xl font-bold font-young">
                    Info Kesehatan
                  </h3>

                  <div className="flex flex-col gap-2">
                    <label className="text-xl font-medium">
                      Riwayat Alergi
                    </label>
                    <textarea
                      name="medical_conditions"
                      placeholder="Contoh: alergi debu, makanan laut, dll"
                      className="border-tertiary-normal p-3 text-lg bg-white border-2 rounded-md"
                      rows={3}
                      value={formData.medical_conditions}
                      onChange={handleFormChange}
                    />
                  </div>

                  <hr className="border-t-2 border-neutral-normal" />
                  <h3 className="text-xl font-bold mt-4 font-young">Avatar</h3>

                  <ImageUpload
                    id="avatar"
                    label="Upload Avatar Baru"
                    onChange={(file) => setAvatar(file)}
                  />

                  <div className="flex gap-4 mt-4">
                    <button
                      type="button"
                      onClick={() => setShowEditForm(false)}
                      className="cursor-pointer flex-1 flex justify-center items-center rounded-md h-16 font-bold text-xl font-young bg-transparent border-2 border-neutral-normal hover:border-transparent hover:bg-neutral-normal hover:text-white transition-all"
                    >
                      Batal
                    </button>
                    <button
                      type="submit"
                      disabled={submitLoading}
                      className={`flex-1 flex justify-center items-center ${
                        submitLoading
                          ? "bg-neutral-normal text-white cursor-not-allowed"
                          : "bg-secondary-bg hover:bg-secondary-bg-hover cursor-pointer"
                      } active:bg-secondary-bg-active h-16 font-bold text-xl text-white font-young rounded-md`}
                    >
                      {submitLoading ? "Menyimpan..." : "Simpan Perubahan"}
                    </button>
                  </div>
                </form>

                {/* ====== SECTION KEAMANAN ====== */}
                <div className="mt-6 pt-4 border-t-2 border-neutral-normal">
                  <div className="flex justify-between items-center">
                    <h3 className="text-xl font-bold font-young text-neutral-normal">
                      Keamanan
                    </h3>
                    <div className="flex gap-3">
                      <Link
                        href="/auth/forgot-password"
                        className="inline-flex items-center gap-2 px-4 py-2 border-2 border-neutral-normal hover:bg-neutral-normal hover:text-white font-medium rounded-md transition-colors text-sm"
                      >
                        <svg
                          xmlns="http://www.w3.org/2000/svg"
                          className="h-4 w-4"
                          fill="none"
                          viewBox="0 0 24 24"
                          stroke="currentColor"
                          strokeWidth={2}
                        >
                          <path
                            strokeLinecap="round"
                            strokeLinejoin="round"
                            d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"
                          />
                        </svg>
                        Ganti Password
                      </Link>
                    </div>
                  </div>
                  <p className="text-sm text-neutral-dark mt-2">
                    <span className="font-medium">Ganti Password:</span> Jika
                    kamu masih ingat password lama.
                  </p>
                </div>
              </div>
            </RevealSection>
          )}
        </div>
      </div>
    </Container>
  );
}