import { Boxes, PackageCheck, Truck, Warehouse } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import type { AuthLayoutProps } from '@/types';

export default function AuthLayout({
    title = '',
    description = '',
    children,
}: AuthLayoutProps) {
    return (
        <div className="grid min-h-dvh bg-white lg:grid-cols-2">
            <div className="flex items-center justify-center px-6 py-12">
                <div className="w-full max-w-sm space-y-8">
                    <div className="flex items-center gap-3">
                        <AppLogoIcon className="h-8 w-14 text-neutral-900" />
                        <div className="leading-tight">
                            <div className="text-lg font-semibold text-primary">
                                Aplikasi Pengelolaan Barang
                            </div>
                            <div className="text-xs text-muted-foreground">
                                PT JMC Indonesia
                            </div>
                        </div>
                    </div>

                    <div className="space-y-1">
                        <h1 className="text-xl font-semibold tracking-wide text-primary">
                            {title}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {description}
                        </p>
                    </div>

                    {children}
                </div>
            </div>

            <div className="relative hidden overflow-hidden bg-gradient-to-br from-slate-800 via-slate-700 to-sky-800 lg:block">
                <div className="absolute inset-0 bg-[linear-gradient(to_right,rgba(255,255,255,0.06)_1px,transparent_1px),linear-gradient(to_bottom,rgba(255,255,255,0.06)_1px,transparent_1px)] bg-[size:48px_48px]" />
                <div className="relative flex h-full flex-col items-center justify-center gap-10 p-12 text-white">
                    <Warehouse
                        className="size-28 text-amber-400"
                        strokeWidth={1.2}
                    />
                    <div className="grid grid-cols-3 gap-6 text-sky-100">
                        <Truck className="size-12" strokeWidth={1.2} />
                        <Boxes className="size-12" strokeWidth={1.2} />
                        <PackageCheck className="size-12" strokeWidth={1.2} />
                    </div>
                    <p className="max-w-sm text-center text-sm text-sky-100/90">
                        Kelola barang masuk, kategori, dan pengguna gudang dalam
                        satu aplikasi.
                    </p>
                </div>
            </div>
        </div>
    );
}
