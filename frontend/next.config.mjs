/** @type {import('next').NextConfig} */
const nextConfig = {
    allowedDevOrigins: ['192.168.100.3'],
    async rewrites() {
        const backend = (process.env.LARAVEL_BACKEND_URL || process.env.NEXT_PUBLIC_API_URL?.replace(/\/api\/v1\/?$/, '') || 'http://localhost:8000').replace(/\/$/, '');
        return [
            { source: '/event-entry/:id', destination: `${backend}/public/major-events/:id/entries` },
            { source: '/entry-livewire/:path*', destination: `${backend}/entry-livewire/:path*` },
            { source: '/entry-assets/:path*', destination: `${backend}/entry-assets/:path*` },
        ];
    },
    images: {
        remotePatterns: [
            // Local development
            {
                protocol: 'http',
                hostname: 'localhost',
                port: '8000',
                pathname: '/**',
            },
            {
                protocol: 'http',
                hostname: '127.0.0.1',
                port: '8000',
                pathname: '/**',
            },
            // Production — ganti dengan domain backend production
            {
                protocol: 'https',
                hostname: 'server-sh3.cloud', // ← ganti dengan domain asli
                pathname: '/**',
            },
        ],
    },
};

export default nextConfig;
