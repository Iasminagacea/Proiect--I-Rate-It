<?php
require_once 'model/EntityModel.php';

class EntityController {
    private $entityModel;
    
    public function __construct() {
        $this->entityModel = new EntityModel();
    }
    
    public function getEntities() {
        try {
            $entities = $this->entityModel->getAllEntities();
            return [
                'success' => true,
                'data' => $entities
            ];
        } catch (Exception $e) {
            http_response_code(500);
            return ['error' => $e->getMessage()];
        }
    }
    
    public function getEntity($id) {
        if (!$id) {
            http_response_code(400);
            return ['error' => 'Entity ID required'];
        }
        
        try {
            $entity = $this->entityModel->getEntityById($id);
            if (!$entity) {
                http_response_code(404);
                return ['error' => 'Entity not found'];
            }
            
            return [
                'success' => true,
                'data' => $entity
            ];
        } catch (Exception $e) {
            http_response_code(500);
            return ['error' => $e->getMessage()];
        }
    }
}
?> 