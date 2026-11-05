import Swal from "sweetalert2";
import { useState } from "react";
import useAuth from "./useAuth";
import { useAuth as useAuthContext } from "@/src/contexts/AuthContext";

export default function useSearchMembers() {
    const { user: authContextUser, setAuthUser } = useAuthContext();
    const [username, setUsername] = useState("");
    const [password, setPassword] = useState("");
    const [userData, setUserData] = useState(() => authContextUser || null);
    const { loading, error, login } = useAuth();

    function handleChange(e) { 
        setUsername(e.target.value); 
    }
    
    function handlePasswordChange(e) { 
        setPassword(e.target.value); 
    }

    async function handleSearch(e) {
        if (e && typeof e.preventDefault === "function") {
            e.preventDefault();
        }
        
        const trimmedUser = (username || "").trim();
        if (!trimmedUser || !password) {
            Swal.fire({ 
                icon: "warning", 
                title: "Harap Lengkapi Data",
                text: "Silakan masukkan username dan password terlebih dahulu." 
            });
            return;
        }

        const user = await login(trimmedUser, password);
        
        if (user) {
            setUserData(user);
            setAuthUser(user);
            Swal.fire({
                icon: "success",
                title: "Login Berhasil!",
                html: `<p>Selamat datang kembali, <strong>${user.name}</strong>!</p>`,
                timer: 2000,
                showConfirmButton: false,
            });
        } else {
            setUserData(null);
            Swal.fire({
                icon: "error",
                title: "Login Gagal",
                text: error || "Username atau password salah.",
            });
        }
    }

    return {
        loading,
        searchId: username,
        setSearchId: setUsername,
        password,
        handlePasswordChange,
        handleSearch,
        handleChange,
        userData,
        setUserData,
    };
}
