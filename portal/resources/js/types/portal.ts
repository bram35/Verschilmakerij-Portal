export type Category = {
    id: number;
    name: string;
    admin_only: boolean;
    is_absence?: boolean;
    posts_count?: number;
};

export type StoredFile = {
    id: number;
    name: string;
    mime_type: string | null;
    size: number;
    created_at: string;
};

export type PostListItem = {
    id: number;
    title: string;
    excerpt: string;
    category: Category;
    attachments_count: number;
    pinned: boolean;
    is_private: boolean;
    is_new: boolean;
    absent_from: string | null;
    absent_until: string | null;
    created_at: string;
};

export type Post = {
    id: number;
    title: string;
    body: string | null;
    category_id: number;
    pinned: boolean;
    is_private: boolean;
    absent_from: string | null;
    absent_until: string | null;
    category?: Category;
    author?: { id: number; name: string } | null;
    attachments: StoredFile[];
    recipients?: { id: number; name: string }[];
    recipient_ids?: number[];
    created_at: string;
    updated_at: string;
};

export type Person = {
    id: number;
    name: string;
    is_active: boolean;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    next_page_url: string | null;
    prev_page_url: string | null;
};
