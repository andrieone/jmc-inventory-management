import AppLogoIcon from '@/components/app-logo-icon';

export default function AppLogo() {
    return (
        <>
            <AppLogoIcon className="h-6 w-10 shrink-0 text-white" />
            <div className="grid flex-1 text-left text-sm">
                <span className="truncate leading-tight font-semibold text-white">
                    Aplikasi Pengelolaan Barang
                </span>
            </div>
        </>
    );
}
