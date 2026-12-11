export class ApiError extends Error {
  constructor(message, status, code = 'api_error', fields = {}) {
    super(message);
    this.status = status;
    this.code = code;
    this.fields = fields;
  }
}

export function criarProdutosApi({ baseUrl, fetchImpl = fetch }) {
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
    listar: () => request('/produtos'),
    cadastrar: (dados) => request('/produtos', { method: 'POST', body: JSON.stringify(dados) }),
    atualizar: (id, dados) => request(`/produtos/${id}`, { method: 'PUT', body: JSON.stringify(dados) }),
    remover: (id) => request(`/produtos/${id}`, { method: 'DELETE' }),
  };
}