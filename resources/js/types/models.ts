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

export type IncomingGoodItem = {
    id: number;
    code: string;
    name: string;
    price: number;
    quantity: number;
    unit: string;
    total: number;
};

export type IncomingGoodListItem = {
    id: number;
    created_at: string;
    origin: string;
    letter_number: string | null;
    operator: string;
    category: string;
    sub_category: string;
    has_attachment: boolean;
    is_verified: boolean;
    grand_total: number;
    items: IncomingGoodItem[];
    can: {
        update: boolean;
        delete: boolean;
        verify: boolean;
    };
};

export type IncomingGoodFormItem = {
    name: string;
    price: number | null;
    quantity: number | string;
    unit: string;
    expired_at: string | null;
};

export type EditableIncomingGood = {
    id: number;
    operator_id: number;
    category_id: number;
    sub_category_id: number;
    origin: string;
    letter_number: string | null;
    attachment_name: string | null;
    items: IncomingGoodFormItem[];
};
