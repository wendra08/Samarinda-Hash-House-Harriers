"use client";
import Container from "@/src/components/Container";
import { useState } from "react";
import { memberService } from "@/src/services/memberService";
import Swal from "sweetalert2";
import { RevealSection } from "@/src/components/RevealSection";
import BatikOverlay from "@/src/components/BatikOverlay";
import { useAuth } from "@/src/contexts/AuthContext";
import { useRouter } from "next/navigation";
import Link from "next/link";
import api from "@/src/services/api";
import { EyeIcon, EyeSlashIcon } from "@heroicons/react/24/outline";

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

export default function RegisterPage() {
    const { setAuthUser } = useAuth();
    const router = useRouter();

    const [username, setUsername] = useState("");
    const [gender, setGender] = useState("");
    const [bloodType, setBloodType] = useState("");
    const [jerseySize, setJerseySize] = useState("");
    const [password, setPassword] = useState("");
    const [passwordConfirm, setPasswordConfirm] = useState("");
    const [showPassword, setShowPassword] = useState(false);
    const [showPasswordConfirm, setShowPasswordConfirm] = useState(false);
    const [submitLoading, setSubmitLoading] = useState(false);
    const [formData, setFormData] = useState({
        name: "",
        email: "",
        phone: "",
        date_of_birth: "",
        address: "",
        emergency_contact: "",
        emergency_phone: "",
        medical_conditions: "",
    });

    function handleFormChange(e) {
        setFormData(prev => ({ ...prev, [e.target.name]: e.target.value }));
    }

    async function handleRegister(e) {
        if (e && typeof e.preventDefault === "function") {
            e.preventDefault();
        }

        const trimmedUser = (username || "").trim();
        if (!trimmedUser) {
            Swal.fire({ icon: "warning", title: "Username Wajib Diisi", text: "Silakan buat username untuk akun Anda." });
            return;
        }
        if (trimmedUser.length < 3) {
            Swal.fire({ icon: "warning", title: "Username Terlalu Pendek", text: "Username minimal 3 karakter." });
            return;
        }
        if (!formData.name?.trim() || !formData.email?.trim()) {
            Swal.fire({ icon: "warning", title: "Lengkapi Data", text: "Nama lengkap dan email wajib diisi." });
            return;
        }
        if (!gender) {
            Swal.fire({ icon: "warning", title: "Pilih Gender", text: "Silakan pilih gender terlebih dahulu." });
            return;
        }
        if (password && password.length < 6) {
            Swal.fire({ icon: "warning", title: "Password Terlalu Pendek", text: "Password minimal 6 karakter." });
            return;
        }
        if (password && password !== passwordConfirm) {
            Swal.fire({ icon: "warning", title: "Password Tidak Cocok", text: "Konfirmasi password harus sama dengan password yang dimasukkan." });
            return;
        }

        setSubmitLoading(true);
        try {
            const payload = {
                username: trimmedUser,
                name: formData.name.trim(),
                email: formData.email.trim(),
                gender,
            };

            if (formData.phone?.trim()) payload.phone = formData.phone.trim();
            if (formData.date_of_birth) payload.date_of_birth = formData.date_of_birth;
            if (formData.address?.trim()) payload.address = formData.address.trim();
            if (formData.emergency_contact?.trim()) payload.emergency_contact = formData.emergency_contact.trim();
            if (formData.emergency_phone?.trim()) payload.emergency_phone = formData.emergency_phone.trim();
            if (formData.medical_conditions?.trim()) payload.medical_conditions = formData.medical_conditions.trim();
            if (bloodType) payload.blood_type = bloodType;
            if (jerseySize) payload.jersey_size = jerseySize;
            if (password) {
                payload.password = password;
                payload.password_confirmation = passwordConfirm;
            }

            const res = await memberService.register(payload);
            const { token, user } = res.data;

            localStorage.setItem("token", token);
            api.defaults.headers.common['Authorization'] = `Bearer ${token}`;

            const participant = user.participants?.[0] ?? {};
            const fullUser = {
                ...user,
                role: user.role || 'participant',
                username: trimmedUser,
                hash_id: participant.hash_id,
                membership_type: participant.membership_type || 'none',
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
            };

            localStorage.setItem("user", JSON.stringify(fullUser));
            setAuthUser(fullUser);

            await Swal.fire({
                icon: "success",
                title: "Registrasi Berhasil!",
                html: `
                    <p>Selamat bergabung di SH3, <strong>${user.name}</strong>!</p>
                    <p style="margin-top:4px;font-size:0.9rem;color:#555">
                        Username Anda: <strong>${trimmedUser}</strong>
                    </p>
                    <p style="margin-top:8px;font-size:0.85rem;color:#666">
                        ${password
                            ? "Akun Anda telah aktif dan dapat langsung digunakan untuk login."
                            : "Anda telah login otomatis. Di masa mendatang Anda dapat mereset password via fitur Lupa Password."}
                    </p>
                `,
            });

            router.push("/members/detail");

        } catch (err) {
            const message = err.response?.data?.message || "Terjadi kesalahan, silakan coba lagi.";
            const errors = err.response?.data?.errors;
            
            if (errors?.username) {
                Swal.fire({
                    icon: "error",
                    title: "Username Sudah Dipakai",
                    text: Array.isArray(errors.username) ? errors.username.join(' ') : String(errors.username),
                });
                return;
            }
            if (errors?.email) {
                Swal.fire({
                    icon: "error",
                    title: "Email Sudah Terdaftar",
                    text: Array.isArray(errors.email) ? errors.email.join(' ') : String(errors.email),
                });
                return;
            }
            
            Swal.fire({
                icon: "error",
                title: "Registrasi Gagal",
                text: errors ? Object.values(errors).flat().join(", ") : message,
            });
        } finally {
            setSubmitLoading(false);
        }
    }

    return (
        <Container className="flex flex-col w-full">
            <div className="relative bg-linear-to-b from-primary-light to-primary-light-hover min-h-screen">
                <BatikOverlay />
                <div className="max-w-306 mx-auto px-4 md:px-0 pt-32 pb-16">
                    <RevealSection direction="up">
                        {/* Header Banner */}
                        <div className="text-center max-w-2xl mx-auto mb-10">
                            <h1 className="text-4xl md:text-5xl font-bold font-young text-primary-darker">
                                Pendaftaran Akun SH3
                            </h1>
                            <p className="mt-3 text-sm md:text-base text-neutral-dark">
                                Buat akun pelari Anda untuk kemudahan mendaftar event, mendapatkan nomor Hash ID, dan mengumpulkan poin kegiatan.
                            </p>
                        </div>

                        {/* Content Grid */}
                        <div className="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
                            {/* Main Form */}
                            <div className="lg:col-span-2 bg-primary-light border-2 border-neutral-normal rounded-lg shadow-lg p-6 sm:p-8">
                                <form
                                    onSubmit={handleRegister}
                                    onKeyDown={(e) => {
                                        if (e.key === "Enter" && e.target.tagName !== "TEXTAREA") {
                                            e.preventDefault();
                                            handleRegister(e);
                                        }
                                    }}
                                    className="flex flex-col gap-6"
                                >
                                    {/* SECTION 1: AKUN */}
                                    <div>
                                        <h3 className="text-xl font-bold font-young text-neutral-normal border-b-2 border-neutral-normal pb-2 mb-4">
                                            1. Informasi Akun
                                        </h3>

                                        <div className="grid grid-cols-1 gap-4">
                                            <div>
                                                <label htmlFor="username" className="block text-sm font-semibold text-neutral-dark mb-1">
                                                    Username <span className="text-red-500">*</span>
                                                </label>
                                                <input
                                                    id="username"
                                                    name="username"
                                                    type="text"
                                                    required
                                                    value={username}
                                                    onChange={e => setUsername(e.target.value)}
                                                    placeholder="john_doe (minimal 3 karakter)"
                                                    className="w-full p-3 bg-white border-2 border-neutral-normal rounded-md text-neutral-dark focus:border-secondary-bg focus:outline-none transition"
                                                />
                                                <p className="text-xs text-neutral-dark/70 mt-1">Username akan digunakan untuk masuk (login) ke akun Anda.</p>
                                            </div>

                                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                                <div>
                                                    <label htmlFor="password" className="block text-sm font-semibold text-neutral-dark mb-1">
                                                        Password <span className="text-neutral-dark/60 font-normal text-xs">(opsional)</span>
                                                    </label>
                                                    <div className="relative">
                                                        <input
                                                            id="password"
                                                            name="password"
                                                            type={showPassword ? "text" : "password"}
                                                            value={password}
                                                            onChange={e => setPassword(e.target.value)}
                                                            placeholder="Minimal 6 karakter"
                                                            className="w-full p-3 pr-10 bg-white border-2 border-neutral-normal rounded-md text-neutral-dark focus:border-secondary-bg focus:outline-none transition"
                                                        />
                                                        <button
                                                            type="button"
                                                            onClick={() => setShowPassword(!showPassword)}
                                                            className="absolute right-3 top-1/2 -translate-y-1/2 text-neutral-normal hover:text-neutral-dark focus:outline-none cursor-pointer"
                                                        >
                                                            {showPassword ? <EyeSlashIcon className="w-5 h-5" /> : <EyeIcon className="w-5 h-5" />}
                                                        </button>
                                                    </div>
                                                </div>

                                                {password ? (
                                                    <div>
                                                        <label htmlFor="password_confirmation" className="block text-sm font-semibold text-neutral-dark mb-1">
                                                            Konfirmasi Password <span className="text-red-500">*</span>
                                                        </label>
                                                        <div className="relative">
                                                            <input
                                                                id="password_confirmation"
                                                                name="password_confirmation"
                                                                type={showPasswordConfirm ? "text" : "password"}
                                                                value={passwordConfirm}
                                                                onChange={e => setPasswordConfirm(e.target.value)}
                                                                placeholder="Ulangi password"
                                                                className="w-full p-3 pr-10 bg-white border-2 border-neutral-normal rounded-md text-neutral-dark focus:border-secondary-bg focus:outline-none transition"
                                                            />
                                                            <button
                                                                type="button"
                                                                onClick={() => setShowPasswordConfirm(!showPasswordConfirm)}
                                                                className="absolute right-3 top-1/2 -translate-y-1/2 text-neutral-normal hover:text-neutral-dark focus:outline-none cursor-pointer"
                                                            >
                                                                {showPasswordConfirm ? <EyeSlashIcon className="w-5 h-5" /> : <EyeIcon className="w-5 h-5" />}
                                                            </button>
                                                        </div>
                                                    </div>
                                                ) : (
                                                    <div className="flex items-center text-xs text-neutral-dark/70 italic pt-2 sm:pt-6">
                                                        Bila dikosongkan, Anda dapat menggunakan menu Lupa Password di kemudian hari.
                                                    </div>
                                                )}
                                            </div>
                                        </div>
                                    </div>

                                    {/* SECTION 2: DATA DIRI */}
                                    <div>
                                        <h3 className="text-xl font-bold font-young text-neutral-normal border-b-2 border-neutral-normal pb-2 mb-4">
                                            2. Data Diri Pelari
                                        </h3>

                                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                            <div>
                                                <label htmlFor="name" className="block text-sm font-semibold text-neutral-dark mb-1">
                                                    Nama Lengkap <span className="text-red-500">*</span>
                                                </label>
                                                <input
                                                    id="name"
                                                    name="name"
                                                    type="text"
                                                    required
                                                    value={formData.name}
                                                    onChange={handleFormChange}
                                                    placeholder="John Doe"
                                                    className="w-full p-3 bg-white border-2 border-neutral-normal rounded-md text-neutral-dark focus:border-secondary-bg focus:outline-none transition"
                                                />
                                            </div>

                                            <div>
                                                <label htmlFor="email" className="block text-sm font-semibold text-neutral-dark mb-1">
                                                    Email <span className="text-red-500">*</span>
                                                </label>
                                                <input
                                                    id="email"
                                                    name="email"
                                                    type="email"
                                                    required
                                                    value={formData.email}
                                                    onChange={handleFormChange}
                                                    placeholder="you@example.com"
                                                    className="w-full p-3 bg-white border-2 border-neutral-normal rounded-md text-neutral-dark focus:border-secondary-bg focus:outline-none transition"
                                                />
                                            </div>

                                            <div>
                                                <label htmlFor="phone" className="block text-sm font-semibold text-neutral-dark mb-1">
                                                    Nomor Telepon / WhatsApp
                                                </label>
                                                <input
                                                    id="phone"
                                                    name="phone"
                                                    type="text"
                                                    value={formData.phone}
                                                    onChange={handleFormChange}
                                                    placeholder="08123456789"
                                                    className="w-full p-3 bg-white border-2 border-neutral-normal rounded-md text-neutral-dark focus:border-secondary-bg focus:outline-none transition"
                                                />
                                            </div>

                                            <div>
                                                <label htmlFor="date_of_birth" className="block text-sm font-semibold text-neutral-dark mb-1">
                                                    Tanggal Lahir
                                                </label>
                                                <input
                                                    id="date_of_birth"
                                                    name="date_of_birth"
                                                    type="date"
                                                    value={formData.date_of_birth}
                                                    onChange={handleFormChange}
                                                    className="w-full p-3 bg-white border-2 border-neutral-normal rounded-md text-neutral-dark focus:border-secondary-bg focus:outline-none transition"
                                                />
                                            </div>

                                            <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:col-span-2">
                                                <div>
                                                    <label htmlFor="gender" className="block text-sm font-semibold text-neutral-dark mb-1">
                                                        Gender <span className="text-red-500">*</span>
                                                    </label>
                                                    <select
                                                        id="gender"
                                                        name="gender"
                                                        required
                                                        value={gender}
                                                        onChange={e => setGender(e.target.value)}
                                                        className="w-full p-3 bg-white border-2 border-neutral-normal rounded-md text-neutral-dark focus:border-secondary-bg focus:outline-none transition cursor-pointer"
                                                    >
                                                        <option value="">Pilih Gender...</option>
                                                        {genderOptions.map(opt => (
                                                            <option key={opt.value} value={opt.value}>{opt.label}</option>
                                                        ))}
                                                    </select>
                                                </div>

                                                <div>
                                                    <label htmlFor="blood_type" className="block text-sm font-semibold text-neutral-dark mb-1">
                                                        Golongan Darah
                                                    </label>
                                                    <select
                                                        id="blood_type"
                                                        name="blood_type"
                                                        value={bloodType}
                                                        onChange={e => setBloodType(e.target.value)}
                                                        className="w-full p-3 bg-white border-2 border-neutral-normal rounded-md text-neutral-dark focus:border-secondary-bg focus:outline-none transition cursor-pointer"
                                                    >
                                                        <option value="">Pilih Gol. Darah...</option>
                                                        {bloodTypeOptions.map(opt => (
                                                            <option key={opt.value} value={opt.value}>{opt.label}</option>
                                                        ))}
                                                    </select>
                                                </div>

                                                <div>
                                                    <label htmlFor="jersey_size" className="block text-sm font-semibold text-neutral-dark mb-1">
                                                        Ukuran Jersey
                                                    </label>
                                                    <select
                                                        id="jersey_size"
                                                        name="jersey_size"
                                                        value={jerseySize}
                                                        onChange={e => setJerseySize(e.target.value)}
                                                        className="w-full p-3 bg-white border-2 border-neutral-normal rounded-md text-neutral-dark focus:border-secondary-bg focus:outline-none transition cursor-pointer"
                                                    >
                                                        <option value="">Pilih Ukuran...</option>
                                                        {jerseySizeOptions.map(opt => (
                                                            <option key={opt.value} value={opt.value}>{opt.label}</option>
                                                        ))}
                                                    </select>
                                                </div>
                                            </div>

                                            <div className="sm:col-span-2">
                                                <label htmlFor="address" className="block text-sm font-semibold text-neutral-dark mb-1">
                                                    Alamat Tinggal
                                                </label>
                                                <input
                                                    id="address"
                                                    name="address"
                                                    type="text"
                                                    value={formData.address}
                                                    onChange={handleFormChange}
                                                    placeholder="Jl. Merdeka No. 1, Samarinda"
                                                    className="w-full p-3 bg-white border-2 border-neutral-normal rounded-md text-neutral-dark focus:border-secondary-bg focus:outline-none transition"
                                                />
                                            </div>
                                        </div>
                                    </div>

                                    {/* SECTION 3: KONTAK DARURAT & KESEHATAN */}
                                    <div>
                                        <h3 className="text-xl font-bold font-young text-neutral-normal border-b-2 border-neutral-normal pb-2 mb-4">
                                            3. Kontak Darurat & Catatan Kesehatan
                                        </h3>

                                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                            <div>
                                                <label htmlFor="emergency_contact" className="block text-sm font-semibold text-neutral-dark mb-1">
                                                    Nama Kontak Darurat
                                                </label>
                                                <input
                                                    id="emergency_contact"
                                                    name="emergency_contact"
                                                    type="text"
                                                    value={formData.emergency_contact}
                                                    onChange={handleFormChange}
                                                    placeholder="Nama keluarga / kerabat terdekat"
                                                    className="w-full p-3 bg-white border-2 border-neutral-normal rounded-md text-neutral-dark focus:border-secondary-bg focus:outline-none transition"
                                                />
                                            </div>

                                            <div>
                                                <label htmlFor="emergency_phone" className="block text-sm font-semibold text-neutral-dark mb-1">
                                                    Nomor Telepon Darurat
                                                </label>
                                                <input
                                                    id="emergency_phone"
                                                    name="emergency_phone"
                                                    type="text"
                                                    value={formData.emergency_phone}
                                                    onChange={handleFormChange}
                                                    placeholder="08123456789"
                                                    className="w-full p-3 bg-white border-2 border-neutral-normal rounded-md text-neutral-dark focus:border-secondary-bg focus:outline-none transition"
                                                />
                                            </div>

                                            <div className="sm:col-span-2">
                                                <label htmlFor="medical_conditions" className="block text-sm font-semibold text-neutral-dark mb-1">
                                                    Riwayat Alergi / Kondisi Medis <span className="text-neutral-dark/60 font-normal text-xs">(opsional)</span>
                                                </label>
                                                <textarea
                                                    id="medical_conditions"
                                                    name="medical_conditions"
                                                    rows={2}
                                                    value={formData.medical_conditions}
                                                    onChange={handleFormChange}
                                                    placeholder="Contoh: alergi debu, asma, riwayat cedera lutut, dll (kosongkan jika tidak ada)"
                                                    className="w-full p-3 bg-white border-2 border-neutral-normal rounded-md text-neutral-dark focus:border-secondary-bg focus:outline-none transition"
                                                />
                                            </div>
                                        </div>
                                    </div>

                                    {/* SUBMIT BUTTON */}
                                    <div className="pt-2">
                                        <button
                                            type="submit"
                                            disabled={submitLoading}
                                            className="w-full flex justify-center items-center py-4 px-6 rounded-md bg-secondary-bg hover:bg-secondary-bg-hover active:bg-secondary-bg-active text-white font-young font-bold text-xl cursor-pointer shadow-md transition-all disabled:opacity-60 disabled:cursor-not-allowed"
                                        >
                                            {submitLoading ? "Memproses Pendaftaran..." : "Daftar Akun Sekarang"}
                                        </button>
                                        <p className="text-center text-xs text-neutral-dark mt-2">
                                            Tekan <strong>Enter</strong> setelah selesai mengisi formulir untuk mendaftar akun.
                                        </p>
                                    </div>
                                </form>
                            </div>

                            {/* Sidebar Keuntungan Memiliki Akun */}
                            <div className="flex flex-col gap-5">
                                <div className="bg-primary-light border-2 border-neutral-normal rounded-lg shadow-lg p-6">
                                    <h3 className="text-2xl font-bold font-young text-primary-normal mb-4">
                                        Keuntungan Memiliki Akun
                                    </h3>

                                    <ul className="space-y-3.5 text-sm text-neutral-dark">
                                        <li className="flex items-start gap-2.5">
                                            <span className="text-secondary-bg font-bold">✓</span>
                                            <span><strong>Pendaftaran Event Cepat:</strong> Data profil otomatis terisi setiap kali mendaftar event lari mingguan maupun major event.</span>
                                        </li>
                                        <li className="flex items-start gap-2.5">
                                            <span className="text-secondary-bg font-bold">✓</span>
                                            <span><strong>Nomor Hash ID & QR Presensi:</strong> Memiliki nomor Hash ID dan kode QR pribadi untuk check-in presensi di lokasi lari.</span>
                                        </li>
                                        <li className="flex items-start gap-2.5">
                                            <span className="text-secondary-bg font-bold">✓</span>
                                            <span><strong>Poin Reward & Leaderboard:</strong> Mengumpulkan poin keikutsertaan event dan melihat peringkat Anda di Leaderboard.</span>
                                        </li>
                                        <li className="flex items-start gap-2.5">
                                            <span className="text-secondary-bg font-bold">✓</span>
                                            <span><strong>Riwayat Tiket & Transaksi:</strong> Seluruh tiket event, nomor BIB, dan bukti pembayaran tersimpan rapi di profil Anda.</span>
                                        </li>
                                        <li className="flex items-start gap-2.5">
                                            <span className="text-secondary-bg font-bold">✓</span>
                                            <span><strong>Akses Beli Membership:</strong> Setelah memiliki akun, Anda dapat berlangganan paket membership resmi untuk menikmati diskon khusus dan saldo e-wallet.</span>
                                        </li>
                                    </ul>
                                </div>

                                <div className="bg-primary-light border-2 border-neutral-normal rounded-lg p-4 text-center text-sm text-neutral-dark">
                                    <p>Sudah punya akun pelari?</p>
                                    <Link
                                        href="/members/detail"
                                        className="text-secondary-bg font-bold underline hover:text-secondary-bg-hover mt-1 inline-block"
                                    >
                                        Login di sini
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </RevealSection>
                </div>
            </div>
        </Container>
    );
}
