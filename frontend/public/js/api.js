export class ApiError extends Error {
  constructor(message, status, code = 'api_error', fields = {}) {
    super(message);
    this.status = status;
    this.code = code;
    this.fields = fields;
  }
}

function buildQuery(params = {}) {
  const qs = new URLSearchParams();
  for (const [key, val] of Object.entries(params)) {
    if (val !== undefined && val !== null && String(val).trim() !== '') {
      qs.set(key, String(val).trim());
    }
  }
  const str = qs.toString();
  return str ? `?${str}` : '';
}

export function criarEstoqueOnApi({ baseUrl, fetchImpl = fetch }) {
  async function request(path, options = {}) {
    let response;
    try {
      response = await fetchImpl(`${baseUrl}${path}`, {
        ...options,
        headers: {
          Accept: 'application/json',
          ...(options.body ? { 'Content-Type': 'application/json' } : {}),
          ...(options.headers || {}),
        },
      });
    } catch {
      throw new ApiError('Não foi possível conectar ao servidor da API.', 0, 'network_error');
    }

    if (response.status === 204) {
      return null;
    }

    let payload;
    try {
      payload = await response.json();
    } catch {
      throw new ApiError('Resposta inválida recebida do servidor.', response.status, 'invalid_response');
    }

    if (!response.ok) {
      const err = payload?.error || {};
      throw new ApiError(
        err.message || 'Erro ao processar requisição.',
        response.status,
        err.code || 'api_error',
        err.fields || {}
      );
    }

    return payload;
  }

  return {
    categorias: {
      listar: () => request('/categorias'),
      cadastrar: (dados) => request('/categorias', { method: 'POST', body: JSON.stringify(dados) }),
      atualizar: (id, dados) => request(`/categorias/${id}`, { method: 'PUT', body: JSON.stringify(dados) }),
      remover: (id) => request(`/categorias/${id}`, { method: 'DELETE' }),
    },
    produtos: {
      listar: (filtros = {}) => request(`/produtos${buildQuery(filtros)}`),
      cadastrar: (dados) => request('/produtos', { method: 'POST', body: JSON.stringify(dados) }),
      atualizar: (id, dados) => request(`/produtos/${id}`, { method: 'PUT', body: JSON.stringify(dados) }),
      remover: (id) => request(`/produtos/${id}`, { method: 'DELETE' }),
    },
    estoque: {
      listar: (filtros = {}) => request(`/movimentacoes${buildQuery(filtros)}`),
      movimentar: (dados) => request('/movimentacoes', { method: 'POST', body: JSON.stringify(dados) }),
    },
    auditoria: {
      listar: (filtros = {}) => request(`/auditoria${buildQuery(filtros)}`),
    },
  };
}