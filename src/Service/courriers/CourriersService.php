<?php

namespace App\Service\courriers;

use App\Dto\utils\ConditionCriteria;
use App\Dto\utils\OrderCriteria;
use App\Dto\utils\PaginationCriteria;
use App\Entity\courriers\Courriers;
use App\Entity\utilisateurs\Utilisateurs;
use App\Repository\courriers\CourriersRepository;
use App\Service\utils\BaseService;
use App\Service\utils\MailService;
use App\Service\utils\ValidationService;
use Doctrine\ORM\EntityManagerInterface;
use App\Dto\courriers\CourriersDto;
use App\Entity\courriers\DetailPersonnes;
use App\Entity\courriers\VueHistoriqueDetails;
use App\Service\messages\HistoriquesService;
use Exception;

class CourriersService extends BaseService
{
    public function __construct(
        private readonly CourriersRepository $repo,
        private readonly ValidationService $validator,
        EntityManagerInterface $entityManager,
        private readonly MailService $mailService,
        private readonly VueHistoriqueDetailsService $vueHistoriqueDetailsService,
        private readonly DetailPersonnesService $detailPersonnesService,
        private readonly HistoriquesService $historiquesService,
        private readonly EntitesService $entitesService,
        private readonly EmployeursService $employeursService
    ) {
        parent::__construct($entityManager);
    }
    
    protected function getRepository()
    {
        return $this->repo;
    }
    /**
     * Génère une référence automatique au format JJMMAAAA/REFN
     */
    public function generateReference(): string
    {
        $date = new \DateTimeImmutable();
        $dateStr = (int)$date->format('Ydm') + 10071007;
        $count = $this->repo->countDailyCourriers($date);

        return $dateStr . '/' . ($count + 1);
    }
    public function countYearlyCourriers(?int $annee= null): int
    {
        $date = new \DateTimeImmutable();
        if ($annee === null) {
            $annee = $date->format('Y');
        }
        return $this->repo->countYearlyCourriers($annee);
    }
    

    /**
     * Récupère un courrier par son ID
     */
    public function getCourrierById(int $id): ?Courriers
    {
        return $this->getById($id);
    }
    public function getValidatedCourrier(int $courrierId): Courriers
    {
        $courrier = $this->getCourrierById($courrierId);
        $this->validator->throwIfNull($courrier, "Courrier avec l'ID $courrierId introuvable.");
        return $courrier;
    }

    /**
     * Supprime logiquement un courrier
     */
    public function supprimerCourrier(int $id): void
    {
        $courrier = $this->getValidatedCourrier($id);

        if ($courrier->getCloturePar() !== null) {
            throw new Exception("Le courrier est déjà clôturé, impossible de le supprimer");
        }

        $courrier->delete();
        $this->save($courrier);
    }
    public function envoyerMailDetailPersonne(DetailPersonnes $detailPersonne,Courriers $courrier): void
    {
        $messageCourrier = $this->genererMessageInsertionCourrier($detailPersonne, $courrier);
        $this->mailService->sendEmail($detailPersonne->getEmail(),"Référence de suivi de votre courrier au Mesupres" ,$messageCourrier);
    }
    public function genererListeDetailPersonne(CourriersDto $dto,Courriers $courrier): void
    {
        foreach ($dto->getDetailPersonnes() as $detailPersonne) {
            $nom = $detailPersonne->getName() ? mb_strtoupper($detailPersonne->getName()) : null;
            $prenom = $detailPersonne->getPrenom() ? mb_convert_case($detailPersonne->getPrenom(), MB_CASE_TITLE) : null;

            $detailPersonneEntity = new DetailPersonnes();
            $detailPersonneEntity->setCourrier($courrier);
            $detailPersonneEntity->setName($nom);
            $detailPersonneEntity->setPrenom($prenom);
            $detailPersonneEntity->setEmail($detailPersonne->getEmail());
            $detailPersonneEntity->setTelephone($detailPersonne->getTelephone());
            $detailPersonneEntity->setMatricule($detailPersonne->getMatricule());
            $employeur = $detailPersonne->getEmployeurId() ? $this->employeursService->getVerifierById($detailPersonne->getEmployeurId()) : null;
            $detailPersonneEntity->setEmployeur($employeur);

            $entite = $this->entitesService->getVerifierById($detailPersonne->getEntiteId());
            $detailPersonneEntity->setEntite($entite);

            $this->envoyerMailDetailPersonne($detailPersonneEntity, $courrier);
            $courrier->addDetailPersonne($detailPersonneEntity);
        }
        
    }
    public function saveDto(Utilisateurs $utilisateur,CourriersDto $dto): Courriers
    {
        $this->em->getConnection()->beginTransaction();
        try {
            $courrier = new Courriers();
            $courrier->setReference($this->generateReference());
            $object = $dto->getIsConfidentiel() ? "Pli fermé" : $dto->getObject();
            $courrier->setObject($object);
            $courrier->setIsConfidentiel($dto->getIsConfidentiel());
            if(!$dto->getIsConfidentiel()){
                $courrier->setDescription($dto->getDescription());
            }
            $this->genererListeDetailPersonne($dto, $courrier);
            $courrier->setCreateur($utilisateur);
            $result = $this->save($courrier);
            $this->em->getConnection()->commit();
            return $result;
            
        } catch (Exception $e) {
            $this->em->getConnection()->rollBack();
            throw $e;
        }
    }
    public function updateDto(Utilisateurs $utilisateur,Courriers $courrier, CourriersDto $dto): Courriers
    {
        $this->em->getConnection()->beginTransaction();
        try {
            if($courrier->getCreateur()->getId() != $utilisateur->getId()){
                throw new Exception("Seule l'auteur du courrier peut le modifier son courrier");
            }
            // if ($courriers->getDateMessage()) {
            //     throw new Exception("Le courrier a déjà été envoyé, vous ne pouvez plus le modifier");
            // }
            $object = $dto->getIsConfidentiel() ? "Pli fermé" : $dto->getObject();
            $courrier->setObject($object);
            $courrier->setIsConfidentiel($dto->getIsConfidentiel());
            if(!$dto->getIsConfidentiel()){
                $courrier->setDescription($dto->getDescription());
            }
            $this->detailPersonnesService->deteteDetailPersonne($courrier->getId());
            $this->genererListeDetailPersonne($dto, $courrier);
            $result = $this->save($courrier);
            $this->em->getConnection()->commit();
            return $result;
        } catch (Exception $e) {
            $this->em->getConnection()->rollBack();
            throw $e;
        }
    }
    public function updateDtoId(Utilisateurs $utilisateur,int $id, CourriersDto $dto): Courriers
    {
        $courrier = $this->getVerifierById($id);
        return $this->updateDto($utilisateur, $courrier, $dto);
    }

   
    public function getAllCourierByUser(Utilisateurs $utilisateurs,String $reference,OrderCriteria $orderCriteria,PaginationCriteria $paginationCriteria): array
    {
        $conditions = [
            new ConditionCriteria('createur', $utilisateurs->getId(), '='),
            new ConditionCriteria('reference' , $reference, 'LIKE'),
            new ConditionCriteria($orderCriteria->getField()[0], $paginationCriteria->getValue(), '<'),

        ];
        return $this->search($conditions, $orderCriteria, $paginationCriteria);
    }
    public function getAllCourrierByUserDate(Utilisateurs $utilisateurs,String $reference, \DateTimeInterface $date, int $limit = 10): array
    {
        return $this->getAllCourierByUser($utilisateurs, $reference,new OrderCriteria('dateCreation','DESC'), new PaginationCriteria($date,$limit));
    }
    public function getAllCourrierByUserDateJson(Utilisateurs $utilisateurs,String $reference ,\DateTimeInterface $date, int $limit = 10): array
    {
        $courriers = $this->getAllCourrierByUserDate($utilisateurs,$reference, $date, $limit);
        $excludes = ['deletedAt',"dateValidation","cloturePar"];
        $data = [];
        for ($i = 0; $i < count($courriers); $i++) {
            $data[$i] = $courriers[$i]->toArray($excludes);
            $detailPersonnes = $this->detailPersonnesService->getByCourrierId($courriers[$i]->getId());
            $data[$i]['detailPersonnes'] = $this->detailPersonnesService->transformerArray($detailPersonnes, ['deletedAt','id']);
        }
        return $data;
    }
    public function getAllByUser(Utilisateurs $user,OrderCriteria $orderCriteria,PaginationCriteria $paginationCriteria,bool $isSend, ?bool $isTraiterAt = null,?bool $isRecu = null,?bool $isAttenteAt = null): array
    {
        $result = $this->vueHistoriqueDetailsService->getHistoriques($user, $orderCriteria,$paginationCriteria,$isSend,$isTraiterAt,$isRecu,$isAttenteAt);
        return $result;
    }
    public function getAllByUserJson(Utilisateurs $user,OrderCriteria $orderCriteria,PaginationCriteria $paginationCriteria,bool $isSend,?bool $isTraiterAt = null,?bool $isRecu = null,?bool $isAttenteAt = null): array
    {
        if($isRecu == true) {
            $orderCriteria= new OrderCriteria('isReadAt','DESC');
        }
        if ($isTraiterAt) {
            $orderCriteria= new OrderCriteria('isTraiterAt','DESC');
        }
        $exclude = ['deletedAt','utilisateurId','destinataireId','expediteurId','dateReception'];
        $historique = $this->getAllByUser($user, $orderCriteria, $paginationCriteria, $isSend, $isTraiterAt, $isRecu, $isAttenteAt);
        return $this->vueHistoriqueDetailsService->transformerArrayUtilisateur($historique, $exclude);
    }

    public function cloneCourrier(Courriers $courrierOriginal): Courriers
    {
        $clone = new Courriers();
        $clone->setId($courrierOriginal->getId());
        $clone->setReference($courrierOriginal->getReference()); // ou générer une nouvelle référence
        $clone->setObject($courrierOriginal->getObject());
        $clone->setDescription($courrierOriginal->getDescription());
        $clone->setDateMessage($courrierOriginal->getDateMessage());
        $clone->setCreateur($courrierOriginal->getCreateur());
        $clone->setCreatedAt($courrierOriginal->getCreatedAt());
        $clone->setCloturePar($courrierOriginal->getCloturePar()); // le clone n’est pas encore clôturé
        return $clone;
    }
    public function genererDivClorer(DetailPersonnes $detailPersonne,Utilisateurs $utilisateur,Courriers $courrier)
    {
        $nom = $detailPersonne->getName() . ' ' . $detailPersonne->getPrenom();
        $adresse = $utilisateur->getAdresse();
        $messageHtml = "<p>Nous vous informons que votre courrier portant la référence <strong>".$courrier->getReference()."</strong> a été traité.</p> 
                        <p>Objet du courrier : <strong>".$courrier->getObject()."</strong></p> 
                        <br>
                        <p>Merci de vous présenter à l'adresse suivante :</p> 
                        <p><strong>Adresse :</strong> {$adresse}</p> 
                        <br>
                        <p>Merci de vous munir d’une pièce d’identité lors de votre passage.</p>";
        return $this->mailService->getHtmlMail($nom, $messageHtml);
    }
    public function envoyerMailCloturer(Courriers $courrier,Utilisateurs $utilisateur)
    {
        $subject = "Votre courrier au Mesupres n° ".$courrier->getReference()." est traité";
        $listeDetailsPersonnes = $courrier->getDetailPersonnes();
        foreach ($listeDetailsPersonnes as $detailPersonne) {
            $html = $this->genererDivClorer($detailPersonne, $utilisateur, $courrier);
            $this->mailService->sendEmail($detailPersonne->getEmail(), $subject, $html);
        }
    }
    /**
     * @param string $reference
     * @return Courriers|null
     */
    public function getByReference(string $reference)
    {
        $conditions = [
            new ConditionCriteria('reference', $reference, '='),
        ];


        $valiny = $this->search($conditions)[0] ?? null;
        
        return $valiny;
    }
    private function genererEmailSuviDetailPersonne(DetailPersonnes $detailPersonne,Courriers $courrier,String $listeDiv)
    {
        if ($detailPersonne->getEmail() === null) {
            return ;
        }
        $nom = $detailPersonne->getName() . ' ' . $detailPersonne->getPrenom();
            
        $message=$this->mailService->getHtmlMail($nom, $listeDiv);
        $this->mailService->sendEmail($detailPersonne->getEmail(), "Suivi de votre courrier n° ".$courrier->getReference(), $message);

    }
    public function genererEmailSuiviMessage(Courriers $courrier, array $listeMessage)
    {
        $listeDetailsPersonnes = $this->detailPersonnesService->getByCourrierId($courrier->getId());
        if (empty($listeDetailsPersonnes)) {
            return;
        }

        [$detenteur, $adresse] = $this->getDetenteurActuel($listeMessage);
        $listDiv = $this->genererTableauHistorique($listeMessage);
        $corpsEmail = $this->genererCorpsEmail($courrier, $detenteur, $adresse, $listDiv);

        foreach ($listeDetailsPersonnes as $detailPersonne) {
            $this->genererEmailSuviDetailPersonne($detailPersonne, $courrier, $corpsEmail);
        }
    }

    private function getDetenteurActuel(array $listeMessage): array
    {
        if (empty($listeMessage)) {
            return ['', ''];
        }

        $destinataire = $listeMessage[0]->getDestinataire();
        if (!$destinataire) {
            return ['', ''];
        }

        $detenteur = trim(($destinataire->getNom() ?? '') . ' ' . ($destinataire->getPrenom() ?? ''));
        $adresse = $destinataire->getAdresse() ?? '';

        return [$detenteur, $adresse];
    }

    private function genererTableauHistorique(array $listeMessage): string
    {
        $lignes = '';
        foreach ($listeMessage as $message) {
            $lignes .= $message->getParticipantsHtml();
        }

        return "
            <table style='border-collapse:collapse;width:100%;margin-bottom:10px'>
                <thead>
                    <tr>
                        <th style='border:1px solid #ddd;padding:8px;text-align:left'>Detenteur</th>
                        <th style='border:1px solid #ddd;padding:8px;text-align:left'>Date</th>
                    </tr>
                </thead>
                <tbody>
                    {$lignes}
                </tbody>
            </table>
        ";
    }

    private function genererCorpsEmail(Courriers $courrier, string $detenteur, string $adresse, string $listDiv): string
    {
        return "
            <p>Voici la situation actuelle de votre courrier ayant comme objet : <strong>{$courrier->getObject()}</strong>.</p>
            <p>Situation : <strong> en cours</strong>.</p>
            <p>Détenteur actuel : <strong>{$detenteur}</strong>.</p>
            <p>Adresse : <strong>{$adresse}</strong>.</p>
            <br>
            <p><u><strong>Historique du mouvement : </strong></u></p>
            {$listDiv}
        ";
    }
    public function modifierObservationHistorique(int $idHistorique,Utilisateurs $utilisateur ,?string $observation): ?VueHistoriqueDetails
    {
        $this->historiquesService->modifierObservation($idHistorique, $utilisateur, $observation);
        return $this->vueHistoriqueDetailsService->getByHistoriqueId($idHistorique);
    }
    public function genererMessageInsertionCourrier(DetailPersonnes $detailPersonne,Courriers $courrier)
    {
        $nom = $detailPersonne->getName() . ' ' . $detailPersonne->getPrenom();
        $messageHtml = "<p>Votre courrier ayant comme objet \"" . $courrier->getObject() . "\" a été bien enregistré.</p>"
        .   "<p><strong>Référence : " . $courrier->getReference() . " </strong></p>"
        .   "<p>Vous pouvez suivre son traitement en ligne à l'adresse suivante : https://courrier.mesupres.mg</p>";
        return $this->mailService->getHtmlMail($nom, $messageHtml);
    }
    public function getStatistique(
        Utilisateurs $utilisateur,
        \DateTimeImmutable $dateDebut,
        \DateTimeImmutable $dateFin
    ): array {
        $dateDebut = $dateDebut->setTime(0, 0, 0);
        $dateFin = $dateFin->setTime(23, 59, 59);

        return $this->vueHistoriqueDetailsService->getStatistique(
            $utilisateur,
            $dateDebut,
            $dateFin
        );
    }
    public function getNbCourrierNonTraite(Utilisateurs $utilisateurs) : int{
        return $this->vueHistoriqueDetailsService->getNbCourrierNonTraite($utilisateurs);
    }
    public function getNbCourrierLu(Utilisateurs $utilisateurs) : int{
        return $this->vueHistoriqueDetailsService->getNbCourrierLu($utilisateurs);
    }  
    public function modifierLibelleHistorique(int $idHistorique,Utilisateurs $utilisateur , int $idLibelle): ?VueHistoriqueDetails
    {
        $this->historiquesService->modifierLibelle($idHistorique, $utilisateur, $idLibelle);
        return $this->vueHistoriqueDetailsService->getByHistoriqueId($idHistorique);
    }
    public function getNbCourrierEnAttente(Utilisateurs $utilisateurs) : int{
        return $this->vueHistoriqueDetailsService->getNbCourrierEnAttente($utilisateurs);
    }
  
    
}
