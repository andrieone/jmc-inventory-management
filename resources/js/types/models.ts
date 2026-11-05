import type { Role } from '@/types/auth';

export type Category = {
    id: number;
    code: string;
    name: string;
};

export type SubCategory = {
    id: number;
    category_id: number;
    name: string;
    price_limit: number;
    category?: Category;
};

export type ManagedUser = {
    id: number;
    username: string;
    name: string;
    email: string;
    role: Role;
    is_locked: boolean;
};
