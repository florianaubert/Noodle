CREATE TABLE app_db
(
    loginProprietaire    	  		  VARCHAR(30),
    nomProprietaire      	          VARCHAR(30),
    prenomProprietaire    	          VARCHAR(30),
    emailProprietaire  	  	          VARCHAR(255),
    mdpHacheProprietaire  	          VARCHAR(255),
    mdpProprietaire       	          VARCHAR(50),
    idSondage            	          INT,
    dateCreationSondage               DATETIME,
    codeSecretSondage    	          VARCHAR(255),
    titreSondage         	          VARCHAR(50),
	dureeMinutesEvenement	          INT,
    minimumParticipants  	          INT,
	organiserAuPlusTot	              BOOLEAN,
	eviterWeekEnd			          BOOLEAN,
    invitations  	  	          	  JSON,
	dateEtHoraire			  	      DATETIME,
    disponibilites  	  	          JSON,
    CONSTRAINT pk_db PRIMARY KEY (loginProprietaire, idSondage, dateEtHoraire)
);