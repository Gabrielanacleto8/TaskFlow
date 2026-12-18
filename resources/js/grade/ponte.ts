/**
 * Ponte com os módulos JavaScript já existentes do sistema (modal, confirmação, avisos, requisições
 * e cofre), para que a tabela se comporte como o restante das telas.
 */
import { abrirModal as abrirModalJs } from '../modulos/modal';
import { confirmar as confirmarJs } from '../modulos/confirmacao';
import { notificar as notificarJs, notificarAposRecarregar as notificarAposRecarregarJs } from '../modulos/notificacoes';
import { enviarRequisicao as enviarRequisicaoJs } from '../modulos/requisicao';
import { copiarSegredoDaUrl as copiarSegredoJs } from '../modulos/cofre';

export const abrirModal = abrirModalJs as (url: string, origem?: Element | null) => Promise<void>;
export const confirmar = confirmarJs as (mensagem: string, rotulo?: string) => Promise<boolean>;
export const notificar = notificarJs as (mensagem: string, tipo?: 'sucesso' | 'erro') => void;
export const notificarAposRecarregar = notificarAposRecarregarJs as (mensagem: string) => void;
export const copiarSegredo = copiarSegredoJs as (url: string, campo: string) => Promise<void>;

export const enviarRequisicao = enviarRequisicaoJs as <T = { message?: string }>(
    url: string,
    opcoes?: { metodo?: string; corpo?: unknown; formato?: 'json' | 'html' },
) => Promise<T>;

/** Navega só para endereços do próprio sistema. */
export function navegar(url: string): void {
    const destino = new URL(url, window.location.origin);
    if (destino.origin === window.location.origin) {
        window.location.assign(destino.href);
    }
}
