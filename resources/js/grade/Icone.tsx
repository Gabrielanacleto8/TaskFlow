/**
 * Ícones da tabela (Lucide, curados). Os nomes são os mesmos do componente Blade <x-icone>,
 * para que as definições do servidor (Coluna::icone, Acao) sirvam nos dois lados.
 */
import {
    ArrowDown, ArrowUp, ArrowUpDown, Building2, Calendar, Check, ChevronDown, ChevronLeft, ChevronRight, ChevronsLeft,
    ChevronsRight, ChevronUp, Circle, Code, Columns3, Copy, Database, Download, Ellipsis, Eye, EyeOff, Filter, Globe,
    GripVertical, History, KeyRound, Layers, LoaderCircle, Lock, Mail, Minus, Pencil, Pin, PinOff, Plus, RotateCcw,
    Save, Search, Server, SquareCheck, Star, Tag, Trash2, User, Wifi, X, type LucideIcon,
} from 'lucide-react';

const ICONES: Record<string, LucideIcon> = {
    olho: Eye,
    'olho-fechado': EyeOff,
    editar: Pencil,
    lixeira: Trash2,
    copiar: Copy,
    usuario: User,
    reabrir: RotateCcw,
    concluir: Check,
    baixar: Download,
    mais: Plus,
    menos: Minus,
    circulo: Circle,
    etiqueta: Tag,
    empresa: Building2,
    cadeado: Lock,
    calendario: Calendar,
    estrela: Star,
    globo: Globe,
    servidor: Server,
    'banco-de-dados': Database,
    codigo: Code,
    enviar: Mail,
    rede: Wifi,
    chave: KeyRound,
    historico: History,
    filtro: Filter,
    pesquisar: Search,
    colunas: Columns3,
    fechar: X,
    'seta-baixo': ChevronDown,
    'seta-cima': ChevronUp,
    'mais-opcoes': Ellipsis,
    primeira: ChevronsLeft,
    ultima: ChevronsRight,
    anterior: ChevronLeft,
    proxima: ChevronRight,
    arrastar: GripVertical,
    fixar: Pin,
    desafixar: PinOff,
    'ordem-crescente': ArrowUp,
    'ordem-decrescente': ArrowDown,
    'setas-ordenar': ArrowUpDown,
    visao: Layers,
    salvar: Save,
    selecionar: SquareCheck,
    carregando: LoaderCircle,
};

interface Props {
    nome: string | null | undefined;
    tamanho?: number;
    className?: string;
}

export function Icone({ nome, tamanho = 16, className }: Props) {
    const Componente = (nome && ICONES[nome]) || null;
    if (!Componente) {
        return null;
    }

    return <Componente size={tamanho} strokeWidth={2} className={className} aria-hidden="true" focusable="false" />;
}
