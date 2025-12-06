describe('Pagination Tests - Estimates Page', () => {
  beforeEach(() => {
    cy.visit('/admin/estimates')
    cy.wait(1000)
  })

  /**
   * TESTE 1: Verificar se paginação está visível
   */
  it('should display pagination controls', () => {
    cy.get('[title="Anterior"]').should('exist')
    cy.get('[title="Próximo"]').should('exist')
    cy.get('.flex.gap-2 > button').should('have.length.greaterThan', 0)
  })

  /**
   * TESTE 2: Verificar estado inicial
   */
  it('should start at page 1', () => {
    cy.get('.flex.gap-2 > button')
      .first()
      .should('have.class', 'bg-blue-600')
      .should('contain', '1')
  })

  /**
   * TESTE 3: Botão "Anterior" deve estar desabilitado na página 1
   */
  it('should have "Anterior" button disabled on page 1', () => {
    cy.get('[title="Anterior"]').should('be.disabled')
  })

  /**
   * TESTE 4: Clicar em página 2
   */
  it('should navigate to page 2', () => {
    cy.get('.flex.gap-2 > button').contains('2').click({ force: true })
    cy.wait(500)
    
    // Verificar que estamos na página 2
    cy.get('.flex.gap-2 > button')
      .contains('2')
      .should('have.class', 'bg-blue-600')
  })

  /**
   * TESTE 5: Verificar mudança de itens por página
   */
  it('should change items per page', () => {
    cy.get('select').first().select('25')
    cy.wait(500)
    
    // A tabela deve ser recarregada
    cy.get('table tbody tr').should('exist')
  })

  /**
   * TESTE 6: Verificar texto de paginação
   */
  it('should display pagination info text', () => {
    cy.contains(/Mostrando \d+-\d+ de \d+ registros/).should('be.visible')
  })

  /**
   * TESTE 7: Navegação com botão Próximo
   */
  it('should navigate to next page with button', () => {
    cy.get('[title="Próximo"]').click({ force: true })
    cy.wait(500)
    
    cy.get('.flex.gap-2 > button')
      .contains('2')
      .should('have.class', 'bg-blue-600')
  })

  /**
   * TESTE 8: Verificar IDs dos itens mudam entre páginas
   */
  it('should show different items on different pages', () => {
    // Pegar IDs da primeira página
    cy.get('table tbody tr td:first-child')
      .first()
      .invoke('text')
      .then((firstPageId) => {
        // Ir para página 2
        cy.get('.flex.gap-2 > button').contains('2').click({ force: true })
        cy.wait(500)
        
        // Verificar que os IDs são diferentes
        cy.get('table tbody tr td:first-child')
          .first()
          .invoke('text')
          .should('not.equal', firstPageId)
      })
  })

  /**
   * TESTE 9: Filtrar e validar paginação
   */
  it('should maintain pagination with filters', () => {
    // Selecionar filtro de status
    cy.get('select').eq(1).select('pending')
    cy.wait(500)
    
    // Deve voltar para página 1
    cy.get('.flex.gap-2 > button')
      .first()
      .should('have.class', 'bg-blue-600')
      .should('contain', '1')
  })

  /**
   * TESTE 10: Buscar e validar paginação
   */
  it('should reset to page 1 when searching', () => {
    // Ir para página 2
    cy.get('.flex.gap-2 > button').contains('2').click({ force: true })
    cy.wait(500)
    
    // Fazer uma busca
    cy.get('input[placeholder="Pesquisar"]').type('123')
    cy.wait(500)
    
    // Deve voltar para página 1
    cy.get('.flex.gap-2 > button')
      .first()
      .should('have.class', 'bg-blue-600')
      .should('contain', '1')
  })

  /**
   * TESTE 11: Verificar última página
   */
  it('should disable "Próximo" button on last page', () => {
    // Ir para última página (assumindo que há múltiplas páginas)
    cy.get('.flex.gap-2 > button').then(($buttons) => {
      const lastPageButton = $buttons.last()
      cy.wrap(lastPageButton).click({ force: true })
      cy.wait(500)
      
      // Botão próximo deve estar desabilitado
      cy.get('[title="Próximo"]').should('be.disabled')
    })
  })

  /**
   * TESTE 12: Intervalo de páginas visíveis
   */
  it('should show correct range of page numbers', () => {
    // Na página 1, deve mostrar páginas 1-5 (ou menos se houver menos de 5 páginas)
    cy.get('.flex.gap-2 > button').each(($btn, index) => {
      const pageNum = $btn.text().trim()
      expect(parseInt(pageNum)).to.be.greaterThan(0)
    })
  })

  /**
   * TESTE 13: Verificar consistency de dados
   */
  it('should maintain data consistency across pagination', () => {
    let totalFromInfo = 0
    
    // Pegar total da primeira página
    cy.contains(/Mostrando \d+-\d+ de (\d+)/)
      .invoke('text')
      .then((text) => {
        const matches = text.match(/de (\d+)/)
        totalFromInfo = parseInt(matches[1])
        
        // Ir para página 2 e verificar que o total é o mesmo
        cy.get('.flex.gap-2 > button').contains('2').click({ force: true })
        cy.wait(500)
        
        cy.contains(/Mostrando \d+-\d+ de (\d+)/)
          .invoke('text')
          .then((text2) => {
            const matches2 = text2.match(/de (\d+)/)
            expect(parseInt(matches2[1])).to.equal(totalFromInfo)
          })
      })
  })

  /**
   * TESTE 14: Verificar se from/to estão corretos
   */
  it('should display correct from/to values', () => {
    cy.get('select').first().select('10') // 10 itens por página
    cy.wait(500)
    
    // Página 1 deve ser 1-10
    cy.contains(/Mostrando 1-\d+ de/).should('be.visible')
    
    // Ir para página 2
    cy.get('.flex.gap-2 > button').contains('2').click({ force: true })
    cy.wait(500)
    
    // Página 2 deve ser 11-20
    cy.contains(/Mostrando 11-\d+ de/).should('be.visible')
  })

  /**
   * TESTE 15: Verificar contagem de itens na tabela
   */
  it('should display correct number of items', () => {
    cy.get('select').first().select('10')
    cy.wait(500)
    
    cy.get('table tbody tr').should('have.length.lte', 10)
    cy.get('table tbody tr').should('have.length.greaterThan', 0)
  })
})
