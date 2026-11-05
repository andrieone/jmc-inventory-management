import type { SVGAttributes } from 'react';

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg
            {...props}
            viewBox="0 0 48 24"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
        >
            <path
                d="M3 17C6 5 10 5 12 12C14 19 18 19 21 9C24 -1 27 9 28.5 13C30 17 33 19 36 14"
                stroke="currentColor"
                strokeWidth="3.5"
                strokeLinecap="round"
                strokeLinejoin="round"
            />
            <path
                d="M36 14C38.5 10 41.5 8.5 45 9"
                stroke="#F59E0B"
                strokeWidth="3.5"
                strokeLinecap="round"
            />
        </svg>
    );
}
